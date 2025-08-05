<?php
// config.php
// Configurações do banco de dados BCI Formulário

return [
    // Configurações do banco de dados
    'database' => [
        'host' => 'srv36.prodns.com.br', // Substitua pelo host real fornecido
        'database' => 'bci_formulario',
        'username' => 'bci_formulario',
        'password' => 'mSsMzt]x03PX',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'engine' => 'InnoDB'
    ],
    
    // Configurações de upload
    'upload' => [
        'directory' => 'uploads/',
        'max_size' => 10 * 1024 * 1024, // 10MB
        'allowed_types' => [
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 
            'ppt', 'pptx', 'txt', 'csv'
        ]
    ],
    
    // Configurações de email (opcional para notificações)
    'email' => [
        'smtp_host' => '',
        'smtp_port' => 587,
        'smtp_username' => '',
        'smtp_password' => '',
        'from_email' => 'noreply@bci-irede.com.br',
        'from_name' => 'BCI & iRede',
        'notify_email' => 'contato@bci-irede.com.br'
    ],
    
    // Configurações gerais
    'app' => [
        'name' => 'BCI & iRede - Formulário de Startups',
        'version' => '1.0.0',
        'debug' => false,
        'timezone' => 'America/Sao_Paulo'
    ]
];
?>