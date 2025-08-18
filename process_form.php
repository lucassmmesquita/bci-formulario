<?php
// process_form.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Carregar configurações
$config = require_once 'config.php';

// Definir timezone
date_default_timezone_set($config['app']['timezone']);

function connectDatabase($config) {
    try {
        $dbConfig = $config['database'];
        $dsn = "mysql:host={$dbConfig['host']};dbname={$dbConfig['database']};charset={$dbConfig['charset']}";
        $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {
        throw new Exception('Erro na conexão com o banco de dados: ' . $e->getMessage());
    }
}

function sanitizeInput($input) {
    return is_string($input) ? trim(htmlspecialchars($input, ENT_QUOTES, 'UTF-8')) : $input;
}

function validateRequired($fields, $data) {
    $missing = [];
    foreach ($fields as $field) {
        if (!isset($data[$field]) || empty(trim($data[$field]))) {
            $missing[] = $field;
        }
    }
    return $missing;
}

function processFileUploads($files, $config) {
    $uploadConfig = $config['upload'];
    $uploadDir = $uploadConfig['directory'];
    $processedFiles = [];
    
    // Criar diretório se não existir
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    foreach ($files as $key => $file) {
        if ($file['error'] === UPLOAD_ERR_OK) {
            // Validar tamanho do arquivo
            if ($file['size'] > $uploadConfig['max_size']) {
                throw new Exception("Arquivo {$file['name']} é muito grande. Máximo: " . 
                    round($uploadConfig['max_size'] / 1024 / 1024) . "MB");
            }
            
            $fileName = uniqid() . '_' . basename($file['name']);
            $filePath = $uploadDir . $fileName;
            
            // Validar tipo de arquivo
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            
            if (in_array($fileExtension, $uploadConfig['allowed_types'])) {
                if (move_uploaded_file($file['tmp_name'], $filePath)) {
                    $processedFiles[$key] = [
                        'original_name' => $file['name'],
                        'stored_name' => $fileName,
                        'path' => $filePath,
                        'size' => $file['size'],
                        'type' => $file['type'],
                        'upload_date' => date('Y-m-d H:i:s')
                    ];
                }
            } else {
                throw new Exception("Tipo de arquivo não permitido: {$fileExtension}");
            }
        }
    }
    
    return $processedFiles;
}

function logAction($pdo, $formularioId, $acao, $detalhes = null) {
    try {
        $sql = "INSERT INTO formulario_logs (formulario_id, acao, detalhes, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $formularioId,
            $acao,
            $detalhes,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    } catch (Exception $e) {
        // Log silencioso - não interromper o processo principal
        error_log('Erro ao registrar log: ' . $e->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método não permitido']);
    exit;
}

try {
    // Conectar ao banco
    $pdo = connectDatabase($config);
    
    // Processar dados do POST
    $data = $_POST;
    
    // Processar uploads de arquivos
    $uploadedFiles = [];
    if (!empty($_FILES)) {
        $uploadedFiles = processFileUploads($_FILES, $config);
    }
    
    // Campos obrigatórios
    $requiredFields = [
        'nome', 'cpf', 'nascimento', 'telefone', 'email', 'cidade',
        'nomeStartup', 'descricao', 'setorStartup', 'problema', 'tecnologia', 'estagio',
        'tam', 'sam', 'som', 'concorrentes', 'diferencial',
        'faturamento_atual', 'previsao_faturamento', 'valuation', 
        'investimento_desejado', 'recursos_disponiveis', 'captacao_anterior',
        'estrutura_juridica', 'numero_integrantes', 'linkedin_equipe',
        'experiencia_equipe', 'vinculo_parentesco', 'nivel_envolvimento'
    ];
    
    // Validar campos obrigatórios
    $missingFields = validateRequired($requiredFields, $data);
    if (!empty($missingFields)) {
        throw new Exception('Campos obrigatórios não preenchidos: ' . implode(', ', $missingFields));
    }
    
    // Sanitizar dados
    foreach ($data as $key => $value) {
        if (is_array($value)) {
            $data[$key] = array_map('sanitizeInput', $value);
        } else {
            $data[$key] = sanitizeInput($value);
        }
    }
    
    // Processar arrays (checkboxes múltiplos)
    // Sempre transforme em array e então em JSON
    
    $arrayFields = ['canais', 'riscos', 'tipo_apoio', 'termos'];
    foreach ($arrayFields as $field) {
        if (isset($data[$field]) && is_array($data[$field])) {
            // Se veio como array, codifique em JSON
            $data[$field] = json_encode($data[$field], JSON_UNESCAPED_UNICODE);
        } else {
            // Nenhum checkbox marcado → array vazio
            $data[$field] = json_encode([], JSON_UNESCAPED_UNICODE);
        }
    }
    /*

    $arrayFields = ['canais', 'riscos', 'tipo_apoio', 'termos'];
    foreach ($arrayFields as $field) {
        if (isset($data[$field])) {
            if (is_array($data[$field])) {
                $data[$field] = json_encode($data[$field]);
            }
        } else {
            $data[$field] = json_encode([]);
        }
    }
    */
    // Processar arquivos para JSON
    $data['pitch_deck'] = json_encode($uploadedFiles['pitch_deck'] ?? []);
    $data['cap_table'] = json_encode($uploadedFiles['cap_table'] ?? []);
    $data['plano_financeiro'] = json_encode($uploadedFiles['plano_financeiro'] ?? []);
    
    // SQL de inserção
    $sql = "INSERT INTO formulario_startups_bci (
        nome, cpf, nascimento, telefone, email, cidade,
        nome_startup, descricao, setorStartup, problema, problema_outro,
        tecnologia, tecnologia_outra, estagio, publico, publico_outro,
        canais, tam, sam, som, concorrentes, diferencial, diferencial_outro,
        faturamento_atual, previsao_faturamento, valuation, investimento_desejado,
        recursos_disponiveis, captacao_anterior, riscos, riscos_outro,
        estrutura_juridica, numero_integrantes, linkedin_equipe, experiencia_equipe,
        vinculo_parentesco, tipo_apoio, nivel_envolvimento,
        pitch_deck, cap_table, plano_financeiro, mvp_links, termos,
        data_criacao
    ) VALUES (
        :nome, :cpf, :nascimento, :telefone, :email, :cidade,
        :nome_startup, :descricao, :setorStartup, :problema, :problema_outro,
        :tecnologia, :tecnologia_outra, :estagio, :publico, :publico_outro,
        :canais, :tam, :sam, :som, :concorrentes, :diferencial, :diferencial_outro,
        :faturamento_atual, :previsao_faturamento, :valuation, :investimento_desejado,
        :recursos_disponiveis, :captacao_anterior, :riscos, :riscos_outro,
        :estrutura_juridica, :numero_integrantes, :linkedin_equipe, :experiencia_equipe,
        :vinculo_parentesco, :tipo_apoio, :nivel_envolvimento,
        :pitch_deck, :cap_table, :plano_financeiro, :mvp_links, :termos,
        NOW()
    )";
    
    $stmt = $pdo->prepare($sql);
    
    // Bind dos parâmetros
    $params = [
        ':nome' => $data['nome'],
        ':cpf' => $data['cpf'],
        ':nascimento' => $data['nascimento'],
        ':telefone' => $data['telefone'],
        ':email' => $data['email'],
        ':cidade' => $data['cidade'],
        ':nome_startup' => $data['nomeStartup'],
        ':descricao' => $data['descricao'],
        ':setorStartup' => $data['setorStartup'],
        
        ':problema' => $data['problema'],
        ':problema_outro' => $data['problema_outro'] ?? null,
        ':tecnologia' => $data['tecnologia'],
        ':tecnologia_outra' => $data['tecnologia_outra'] ?? null,
        ':estagio' => $data['estagio'],
        ':publico' => $data['publico'],
        ':publico_outro' => $data['publico_outro'] ?? null,
        ':canais' => $data['canais'],
        ':tam' => $data['tam'],
        ':sam' => $data['sam'],
        ':som' => $data['som'],
        ':concorrentes' => $data['concorrentes'],
        ':diferencial' => $data['diferencial'],
        ':diferencial_outro' => $data['diferencial_outro'] ?? null,
        ':faturamento_atual' => $data['faturamento_atual'],
        ':previsao_faturamento' => $data['previsao_faturamento'],
        ':valuation' => $data['valuation'],
        ':investimento_desejado' => $data['investimento_desejado'],
        ':recursos_disponiveis' => $data['recursos_disponiveis'],
        ':captacao_anterior' => $data['captacao_anterior'],
        ':riscos' => $data['riscos'],
        ':riscos_outro' => $data['riscos_outro'] ?? null,
        ':estrutura_juridica' => $data['estrutura_juridica'],
        ':numero_integrantes' => (int)$data['numero_integrantes'],
        ':linkedin_equipe' => $data['linkedin_equipe'],
        ':experiencia_equipe' => $data['experiencia_equipe'],
        ':vinculo_parentesco' => $data['vinculo_parentesco'],
        ':tipo_apoio' => $data['tipo_apoio'],
        ':nivel_envolvimento' => $data['nivel_envolvimento'],
        ':pitch_deck' => $data['pitch_deck'],
        ':cap_table' => $data['cap_table'],
        ':plano_financeiro' => $data['plano_financeiro'],
        ':mvp_links' => $data['mvp_links'] ?? null,
        ':termos' => $data['termos']
    ];
    
    $stmt->execute($params);
    $insertId = $pdo->lastInsertId();
    
    // Registrar log de criação
    logAction($pdo, $insertId, 'CRIADO', 'Novo formulário submetido');
    
    // Resposta de sucesso
    echo json_encode([
        'success' => true,
        'message' => 'Formulário enviado com sucesso!',
        'id' => $insertId,
        'data' => [
            'startup' => $data['nomeStartup'],
            'email' => $data['email'],
            'data_envio' => date('Y-m-d H:i:s'),
            'arquivos_enviados' => count($uploadedFiles)
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Erro interno do servidor',
        'message' => $e->getMessage()
    ]);
    
    // Log do erro (opcional)
    error_log('Erro no formulário BCI: ' . $e->getMessage());
}
?>