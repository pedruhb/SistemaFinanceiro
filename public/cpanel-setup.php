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
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

    $commands = [
        'optimize:clear',
        'storage:link',
        'migrate --force'
    ];

    foreach ($commands as $command) {
        $kernel->call($command);
        $output .= "Comando 'php artisan {$command}' executado:\n" . $kernel->output() . "\n";
    }
} catch (\Exception $e) {
    $output .= "Erro: " . $e->getMessage();
}

echo "<h2>Setup cPanel - Sistema Financeiro</h2>";
echo "<pre style='background: #111; color: #0f0; padding: 20px; border-radius: 5px;'>{$output}</pre>";
echo "<br><b style='color: red;'>Por questões de segurança, exclua este arquivo (cpanel-setup.php) do servidor após a execução!</b>";
