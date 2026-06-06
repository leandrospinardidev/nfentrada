<?php
$cnpj = $argv[1] ?? '';
$url = "https://publica.cnpj.ws/cnpj/{$cnpj}";
$ctx = stream_context_create([
    'http' => ['timeout' => 15, 'header' => "User-Agent: NFeImport/1.0\r\n"],
    'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
]);
echo @file_get_contents($url, false, $ctx);
