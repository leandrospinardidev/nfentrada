#!/usr/bin/env node
'use strict';

const { spawn, execSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const http = require('http');
const os = require('os');

const PORT = 8080;
const HOST = '127.0.0.1';
const URL = `http://localhost:${PORT}`;

function baseDir() {
  // pkg: executavel fica em dist/, app ao lado ou embutido
  const exeDir = path.dirname(process.execPath);
  if (process.pkg) {
    const beside = path.join(exeDir, 'app');
    if (fs.existsSync(path.join(beside, 'index.php'))) return beside;
    return path.join(path.dirname(process.execPath), 'app');
  }
  return path.join(__dirname, 'app');
}

function findPhp() {
  const candidates = [
    path.join(path.dirname(process.execPath), 'php', 'php.exe'),
    path.join(__dirname, 'php', 'php.exe'),
    path.join(process.env.LOCALAPPDATA || '', 'NFe-Import', 'php', 'php.exe'),
    'C:\\php\\php.exe',
    'C:\\xampp\\php\\php.exe',
  ];

  for (const c of candidates) {
    if (c && fs.existsSync(c)) return c;
  }

  try {
    const out = execSync('where php', { encoding: 'utf8', windowsHide: true }).trim();
    const first = out.split(/\r?\n/)[0];
    if (first && fs.existsSync(first)) return first;
  } catch (_) {}

  try {
    const wingetBase = path.join(process.env.LOCALAPPDATA || '', 'Microsoft', 'WinGet', 'Packages');
    if (fs.existsSync(wingetBase)) {
      for (const dir of fs.readdirSync(wingetBase)) {
        if (dir.startsWith('PHP.PHP.')) {
          const php = path.join(wingetBase, dir, 'php.exe');
          if (fs.existsSync(php)) return php;
        }
      }
    }
  } catch (_) {}

  return null;
}

function waitServer(ms = 15000) {
  return new Promise((resolve, reject) => {
    const start = Date.now();
    const tick = () => {
      const req = http.get(URL, (res) => {
        res.resume();
        resolve();
      });
      req.on('error', () => {
        if (Date.now() - start > ms) reject(new Error('Servidor nao respondeu'));
        else setTimeout(tick, 400);
      });
      req.setTimeout(2000, () => req.destroy());
    };
    tick();
  });
}

function openBrowser(url) {
  const cmd = process.platform === 'win32' ? `start "" "${url}"` : `xdg-open "${url}"`;
  try {
    execSync(cmd, { stdio: 'ignore', windowsHide: true, shell: true });
  } catch (_) {}
}

async function main() {
  const appDir = baseDir();
  const phpExe = findPhp();

  console.log('');
  console.log('  ========================================');
  console.log('   NF-e Import - DUIMP / DI');
  console.log('  ========================================');
  console.log('');
  console.log('  App:  ', appDir);
  console.log('  URL:  ', URL);
  console.log('');

  if (!fs.existsSync(path.join(appDir, 'index.php'))) {
    console.error('  [ERRO] Pasta app/ nao encontrada ao lado do executavel.');
    console.error('  Copie a pasta "app" junto com NFe-Import.exe');
    await pause();
    process.exit(1);
  }

  if (!phpExe) {
    console.error('  [ERRO] PHP nao encontrado.');
    console.error('  Coloque PHP portable em: php\\php.exe (ao lado do .exe)');
    console.error('  Ou instale: winget install PHP.PHP.8.3');
    await pause();
    process.exit(1);
  }

  console.log('  PHP:  ', phpExe);
  console.log('');
  console.log('  Iniciando servidor... (Ctrl+C para parar)');
  console.log('');

  const server = spawn(phpExe, ['-S', `${HOST}:${PORT}`], {
    cwd: appDir,
    stdio: 'inherit',
    windowsHide: false,
  });

  server.on('error', (err) => {
    console.error('  [ERRO]', err.message);
    process.exit(1);
  });

  server.on('exit', (code) => {
    if (code !== null && code !== 0) console.log('  Servidor encerrado (codigo', code + ')');
    process.exit(code || 0);
  });

  process.on('SIGINT', () => server.kill());
  process.on('SIGTERM', () => server.kill());

  try {
    await waitServer();
    openBrowser(URL);
    console.log('  Navegador aberto.');
    console.log('');
  } catch (_) {
    console.log('  Aguarde e abra manualmente:', URL);
    console.log('');
  }
}

function pause() {
  return new Promise((resolve) => {
    console.log('  Pressione Enter para sair...');
    process.stdin.resume();
    process.stdin.once('data', () => resolve());
  });
}

main().catch((e) => {
  console.error(e);
  process.exit(1);
});
