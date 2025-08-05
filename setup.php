<?php
// setup.php
// Script para criar e configurar o banco de dados

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Carregar configurações
$config = require_once 'config.php';

echo "<h1>Setup do Banco de Dados - BCI Formulário</h1>";
echo "<pre>";

try {
    // Conectar ao MySQL (sem especificar database)
    $dsn = "mysql:host={$config['database']['host']};charset={$config['database']['charset']}";
    $pdo = new PDO($dsn, $config['database']['username'], $config['database']['password']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✓ Conexão com MySQL estabelecida\n";
    
    // Criar database se não existir
    $dbName = $config['database']['database'];
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` 
                CHARACTER SET {$config['database']['charset']} 
                COLLATE {$config['database']['collation']}");
    
    echo "✓ Database '{$dbName}' criado/verificado\n";
    
    // Conectar ao database específico
    $dsn = "mysql:host={$config['database']['host']};dbname={$dbName};charset={$config['database']['charset']}";
    $pdo = new PDO($dsn, $config['database']['username'], $config['database']['password']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✓ Conectado ao database '{$dbName}'\n";
    
    // SQL para criar a tabela
    $createTableSQL = "
    CREATE TABLE IF NOT EXISTS formulario_startups_bci (
        -- Chave primária
        id INT AUTO_INCREMENT PRIMARY KEY,
        
        -- Dados do Representante
        nome VARCHAR(255) NOT NULL,
        cpf VARCHAR(14) NOT NULL,
        nascimento DATE,
        telefone VARCHAR(20),
        email VARCHAR(255) NOT NULL,
        cidade VARCHAR(100),
        
        -- Dados da Startup
        nome_startup VARCHAR(255) NOT NULL,
        descricao TEXT,
        
        -- Propósito e Tecnologia
        problema ENUM(
            'acesso_limitado',
            'baixa_eficiencia',
            'altos_custos',
            'falta_digitalizacao',
            'outro'
        ),
        problema_outro VARCHAR(255),
        
        tecnologia ENUM(
            'saas',
            'mobile',
            'iot',
            'ia',
            'blockchain',
            'cloud',
            'outra'
        ),
        tecnologia_outra VARCHAR(255),
        
        estagio ENUM(
            'ideacao',
            'mvp',
            'mvp_validado',
            'faturamento',
            'escalando'
        ),
        
        -- Clientes e Mercado
        publico ENUM(
            'b2c',
            'b2b',
            'b2g',
            'ongs',
            'outro_publico'
        ),
        publico_outro VARCHAR(255),
        
        canais JSON, -- Array de canais
        
        -- Análise de Mercado
        tam ENUM(
            'ate_10mi',
            '10_50mi',
            '50_200mi',
            'acima_200mi'
        ),
        
        sam ENUM(
            'ate_1mi',
            '1_5mi',
            '5_20mi',
            'acima_20mi'
        ),
        
        som ENUM(
            'ate_100k',
            '100k_500k',
            '500k_1mi',
            'acima_1mi'
        ),
        
        -- Concorrência e Diferencial
        concorrentes TEXT,
        
        diferencial ENUM(
            'preco',
            'tecnologia',
            'facilidade',
            'resultados',
            'escalabilidade',
            'outro_diff'
        ),
        diferencial_outro VARCHAR(255),
        
        -- Finanças e Investimento
        faturamento_atual ENUM(
            'ainda_nao',
            'ate_10k',
            '10k_50k',
            'acima_50k'
        ),
        
        previsao_faturamento ENUM(
            'ate_500k',
            '500k_1mi',
            '1mi_5mi',
            'acima_5mi'
        ),
        
        valuation ENUM(
            'nao_definido',
            'ate_2mi',
            '2mi_5mi',
            'acima_5mi'
        ),
        
        investimento_desejado ENUM(
            '50k',
            '100k',
            '250k',
            '500k',
            '1mi_mais'
        ),
        
        recursos_disponiveis TEXT,
        
        captacao_anterior ENUM(
            'nao',
            'editais',
            'anjo',
            'fundos',
            'serie_a'
        ),
        
        -- Riscos e Regulatórios
        riscos JSON, -- Array de riscos
        riscos_outro VARCHAR(255),
        
        estrutura_juridica ENUM(
            'sim_completa',
            'sim_simplificada',
            'ainda_nao'
        ),
        
        -- Equipe
        numero_integrantes INT,
        linkedin_equipe TEXT,
        experiencia_equipe TEXT,
        
        vinculo_parentesco ENUM('sim', 'nao'),
        
        -- Envolvimento com BCI/iRede
        tipo_apoio JSON, -- Array de tipos de apoio
        
        nivel_envolvimento ENUM(
            'apoio_pontual',
            'consultoria',
            'squad_parcial',
            'time_dedicado'
        ),
        
        -- Anexos (armazenados como JSON)
        pitch_deck JSON,
        cap_table JSON,
        plano_financeiro JSON,
        mvp_links TEXT,
        
        -- Termos
        termos JSON, -- Array de termos aceitos
        
        -- Campos de controle
        data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        status ENUM('pendente', 'em_analise', 'aprovado', 'rejeitado') DEFAULT 'pendente',
        observacoes TEXT,
        
        -- Índices
        INDEX idx_cpf (cpf),
        INDEX idx_email (email),
        INDEX idx_startup (nome_startup),
        INDEX idx_status (status),
        INDEX idx_data_criacao (data_criacao),
        INDEX idx_estagio (estagio),
        INDEX idx_investimento (investimento_desejado)
        
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    COMMENT='Formulário de Seleção de Startups BCI/iRede - Armazena candidaturas';
    ";
    
    $pdo->exec($createTableSQL);
    echo "✓ Tabela 'formulario_startups_bci' criada/atualizada\n";
    
    // Criar diretório de uploads
    $uploadDir = $config['upload']['directory'];
    if (!is_dir($uploadDir)) {
        if (mkdir($uploadDir, 0755, true)) {
            echo "✓ Diretório de uploads criado: {$uploadDir}\n";
        } else {
            echo "⚠ Erro ao criar diretório de uploads: {$uploadDir}\n";
        }
    } else {
        echo "✓ Diretório de uploads já existe: {$uploadDir}\n";
    }
    
    // Criar arquivo .htaccess para segurança do diretório uploads
    $htaccessContent = "Options -Indexes\n";
    $htaccessContent .= "deny from all\n";
    $htaccessContent .= "<Files ~ \"\\.(pdf|doc|docx|xls|xlsx|ppt|pptx|txt|csv)$\">\n";
    $htaccessContent .= "allow from all\n";
    $htaccessContent .= "</Files>\n";
    
    file_put_contents($uploadDir . '.htaccess', $htaccessContent);
    echo "✓ Arquivo .htaccess criado para segurança dos uploads\n";
    
    // Criar tabela para logs (opcional)
    $createLogTableSQL = "
    CREATE TABLE IF NOT EXISTS formulario_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        formulario_id INT,
        acao VARCHAR(100),
        detalhes TEXT,
        usuario VARCHAR(100),
        ip_address VARCHAR(45),
        user_agent TEXT,
        data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        
        INDEX idx_formulario_id (formulario_id),
        INDEX idx_acao (acao),
        INDEX idx_data (data_criacao),
        
        FOREIGN KEY (formulario_id) REFERENCES formulario_startups_bci(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    COMMENT='Logs de ações no sistema de formulários';
    ";
    
    $pdo->exec($createLogTableSQL);
    echo "✓ Tabela de logs 'formulario_logs' criada\n";
    
    // Inserir dados de teste (opcional)
    if (isset($_GET['test_data']) && $_GET['test_data'] == '1') {
        $testDataSQL = "
        INSERT INTO formulario_startups_bci (
            nome, cpf, nascimento, telefone, email, cidade,
            nome_startup, descricao, problema, tecnologia, estagio,
            publico, canais, tam, sam, som, concorrentes, diferencial,
            faturamento_atual, previsao_faturamento, valuation, investimento_desejado,
            recursos_disponiveis, captacao_anterior, riscos, estrutura_juridica,
            numero_integrantes, linkedin_equipe, experiencia_equipe, vinculo_parentesco,
            tipo_apoio, nivel_envolvimento, mvp_links, termos
        ) VALUES (
            'João Silva Santos',
            '123.456.789-00',
            '1990-05-15',
            '(11) 99999-9999',
            'joao@teststartup.com',
            'São Paulo/SP',
            'TestStartup Inovadora',
            'Plataforma SaaS para otimização de processos empresariais usando IA',
            'baixa_eficiencia',
            'saas',
            'mvp_validado',
            'b2b',
            JSON_ARRAY('vendas_diretas', 'parcerias'),
            '50_200mi',
            '5_20mi',
            '500k_1mi',
            'Concorrente A, Concorrente B',
            'tecnologia',
            'ate_10k',
            '1mi_5mi',
            'ate_2mi',
            '250k',
            'R\$50 mil - economia própria',
            'editais',
            JSON_ARRAY('tecnicos', 'mercado'),
            'sim_simplificada',
            3,
            'https://linkedin.com/in/joao-silva',
            'João: CEO, 10 anos exp. em tech. Maria: CTO, 8 anos dev. Pedro: CMO, 5 anos marketing.',
            'nao',
            JSON_ARRAY('planejamento', 'captacao'),
            'consultoria',
            'https://teststartup.com/demo',
            JSON_ARRAY('informacoes_verdadeiras', 'autorizo_contato', 'concordo_termos')
        )";
        
        $pdo->exec($testDataSQL);
        echo "✓ Dados de teste inseridos\n";
    }
    
    echo "\n🎉 Setup concluído com sucesso!\n";
    echo "\nPróximos passos:\n";
    echo "1. Verifique se o arquivo process_form.php está no mesmo diretório\n";
    echo "2. Teste o formulário em: index.html\n";
    echo "3. Verifique as permissões do diretório uploads/\n";
    
    if (isset($_GET['test_data']) && $_GET['test_data'] == '1') {
        echo "4. Dados de teste foram inseridos - verifique no banco\n";
    } else {
        echo "4. Para inserir dados de teste, acesse: setup.php?test_data=1\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Erro de banco de dados: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ Erro geral: " . $e->getMessage() . "\n";
}

echo "</pre>";

// Mostrar informações do sistema
echo "<h2>Informações do Sistema</h2>";
echo "<pre>";
echo "PHP Version: " . phpversion() . "\n";
echo "MySQL Extensions: " . (extension_loaded('pdo_mysql') ? '✓ PDO_MySQL' : '❌ PDO_MySQL') . "\n";
echo "Upload Max Size: " . ini_get('upload_max_filesize') . "\n";
echo "Post Max Size: " . ini_get('post_max_size') . "\n";
echo "Max Execution Time: " . ini_get('max_execution_time') . "s\n";
echo "Memory Limit: " . ini_get('memory_limit') . "\n";
echo "</pre>";

// Link para voltar ao formulário
echo '<p><a href="index.html" style="color: #667eea; text-decoration: none; font-weight: bold;">← Voltar ao Formulário</a></p>';
?>