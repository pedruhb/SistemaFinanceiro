<?php
/**
 * Script Utilitário para Hospedagens Compartilhadas (cPanel)
 * Permite rodar comandos críticos do Artisan pelo navegador quando não há acesso SSH.
 * 
 * ATENÇÃO: APAGUE ESTE ARQUIVO APÓS O USO!
 */

$output = "";

try {
    require __DIR__.'/../vendor/autoload.php';
    $app = require_once __DIR__.'/../bootstrap/app.php';
    
    // Configura o banco e a aplicação para forçar a leitura do .env
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    
    // Executa os comandos via Facade Artisan para garantir o carregamento completo do framework
    $commands = [
        'config:clear' => [], // Limpa configurações antigas primeiro
        'migrate' => ['--force' => true], // Cria as tabelas ANTES de tentar limpar o cache
        'optimize:clear' => [],
        'cache:clear' => [],
        'storage:link' => []
    ];

    foreach ($commands as $command => $parameters) {
        try {
            \Illuminate\Support\Facades\Artisan::call($command, $parameters);
            $output .= "Comando 'php artisan {$command}' executado com sucesso:\n" . \Illuminate\Support\Facades\Artisan::output() . "\n";
        } catch (\Exception $e) {
            $output .= "Aviso ignorado no comando '{$command}' (provavelmente a tabela ainda não existia): " . $e->getMessage() . "\n";
        }
    }
} catch (\Exception $e) {
    $output .= "Erro Crítico: " . $e->getMessage() . "\n";
    $output .= "Stack Trace: " . $e->getTraceAsString() . "\n";
}

echo "<h2>Setup cPanel - Sistema Financeiro</h2>";
echo "<pre style='background: #111; color: #0f0; padding: 20px; border-radius: 5px;'>{$output}</pre>";
echo "<br><b style='color: red;'>Por questões de segurança, exclua este arquivo (cpanel-setup.php) do servidor após a execução!</b>";
