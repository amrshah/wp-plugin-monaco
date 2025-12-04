# VS Code Web for Hostinger — Ready-to-Deploy Package

This document contains a ready-to-use package layout, implementation files, and deployment instructions to host **Full VS Code Web** at `https://wpdev.domain.com/vscode` and a secure PHP filesystem API at `https://wpdev.domain.com/api/fs.php` that exposes the **entire WordPress root** (use cautiously).

---

## What this package includes

1. `README.md` — deployment + operational notes
2. `api/config.php` — external config (API key storage)
3. `api/fs.php` — secure-ish filesystem API
4. `api/.htaccess` — basic protections
5. `vscode/extensions/wp-fs/extension.js` — VS Code Web extension (FileSystemProvider)
6. `vscode/README_DEPLOY.md` — where to put the built `out/vscode-web` and how to wire the extension
7. `deploy.sh` — optional helper instructions (manual steps)

---

> **IMPORTANT**: This package gives editing access to the whole WordPress filesystem. Follow the security & operational recommendations in the `README.md` before enabling for multiple developers.

---

## File: `api/config.php`

```php
<?php
// config.php — keep this OUTSIDE public_html if possible
// Example path: /home/username/config/api_key.php

return [
  'API_KEY' => 'replace_with_a_long_random_string_and_store_outside_public_html',
];
```

---

## File: `api/fs.php`

> Note: This script `require`s `config.php` (so you can store secrets outside webroot). It implements list/read/write/delete/mkdir/rename/stat/download-zip. Binary-safe via base64.

```php
<?php
// fs.php
// Place this inside public_html/api/ (or protect as needed)

// load API key from config file (prefer outside webroot)
$config_path = __DIR__ . '/config.php';
if (file_exists($config_path)) {
    $conf = require $config_path;
    $API_KEY = $conf['API_KEY'] ?? '';
} else {
    // fallback: set here but prefer external file
    $API_KEY = 'REPLACE_ME_WITH_STRONG_KEY';
}

$BASE = realpath($_SERVER['DOCUMENT_ROOT']);
if ($BASE === false) { http_response_code(500); exit(json_encode(['error'=>'server misconfigured'])); }

// Simple auth
$provided = $_SERVER['HTTP_X_API_KEY'] ?? ($_GET['key'] ?? '');
if (!hash_equals($API_KEY, $provided)) {
    http_response_code(401);
    header('Content-Type: application/json');
    exit(json_encode(['error'=>'unauthorized']));
}

function resolve_path($rel) {
    global $BASE;
    $rel = ltrim($rel, "/");
    $full = realpath($BASE . '/' . $rel);
    if ($full === false) return false;
    if (strpos($full, $BASE) !== 0) return false;
    return $full;
}

$action = $_GET['action'] ?? 'list';
$path = $_GET['path'] ?? '';
$target = $_GET['target'] ?? '';

header('Content-Type: application/json');

try {
    if ($action === 'list') {
        $full = resolve_path($path ?: '.');
        if (!$full || !is_dir($full)) throw new Exception('invalid path');
        $nodes = array_values(array_filter(scandir($full), function($n){ return !in_array($n, ['.','..']); }));
        $out = [];
        foreach ($nodes as $n) {
            $p = $full . DIRECTORY_SEPARATOR . $n;
            $out[] = ['name'=>$n, 'is_dir'=>is_dir($p), 'size'=>is_file($p)?filesize($p):0, 'mtime'=>filemtime($p)];
        }
        echo json_encode($out);
        exit;
    }

    if ($action === 'read') {
        $full = resolve_path($path);
        if (!$full || !is_file($full)) throw new Exception('invalid file');
        $data = file_get_contents($full);
        echo json_encode(['content_base64' => base64_encode($data), 'size' => strlen($data)]);
        exit;
    }

    if ($action === 'write') {
        $full = resolve_path($path);
        if (!$full) throw new Exception('invalid path');
        $raw = file_get_contents("php://input");
        $is_json = json_decode($raw, true);
        if (is_array($is_json) && isset($is_json['content_base64'])) {
            $bytes = base64_decode($is_json['content_base64']);
        } else {
            $bytes = $raw;
        }
        $dir = dirname($full);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        file_put_contents($full, $bytes);
        echo json_encode(['ok'=>true]);
        exit;
    }

    if ($action === 'delete') {
        $full = resolve_path($path);
        if (!$full) throw new Exception('invalid path');
        if (is_dir($full)) {
            $it = new RecursiveDirectoryIterator($full, RecursiveDirectoryIterator::SKIP_DOTS);
            $files = new RecursiveIteratorIterator($it, RecursiveIteratorIterator::CHILD_FIRST);
            foreach($files as $file) {
                if ($file->isDir()) rmdir($file->getRealPath()); else unlink($file->getRealPath());
            }
            rmdir($full);
        } else unlink($full);
        echo json_encode(['ok'=>true]);
        exit;
    }

    if ($action === 'mkdir') {
        $full = resolve_path($path);
        if (!$full) throw new Exception('invalid path');
        if (!is_dir($full)) mkdir($full, 0755, true);
        echo json_encode(['ok'=>true]);
        exit;
    }

    if ($action === 'rename') {
        $full = resolve_path($path);
        $full2 = resolve_path($target);
        if (!$full || !$full2) throw new Exception('invalid rename paths');
        rename($full, $full2);
        echo json_encode(['ok'=>true]);
        exit;
    }

    if ($action === 'stat') {
        $full = resolve_path($path);
        if (!$full) throw new Exception('invalid path');
        echo json_encode(['is_dir'=>is_dir($full),'size'=>is_file($full)?filesize($full):0,'mtime'=>filemtime($full)]);
        exit;
    }

    if ($action === 'download-zip') {
        $full = resolve_path($path);
        if (!$full || !is_dir($full)) throw new Exception('invalid path');
        $zipname = sys_get_temp_dir() . '/download_' . time() . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($zipname, ZipArchive::CREATE) !== TRUE) throw new Exception('zip open fail');
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($full));
        foreach ($files as $file) {
            if (!$file->isFile()) continue;
            $filePath = $file->getRealPath();
            $relative = substr($filePath, strlen($full) + 1);
            $zip->addFile($filePath, $relative);
        }
        $zip->close();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="download.zip"');
        readfile($zipname);
        unlink($zipname);
        exit;
    }

    throw new Exception('unknown action');

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error'=>$e->getMessage()]);
    exit;
}
```

---

## File: `api/.htaccess`

```apache
# prevent listing
Options -Indexes

# force HTTPS
RewriteEngine On
RewriteCond %{HTTPS} !=on
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# deny direct access to config.php if left in /api
<Files "config.php">
  Require all denied
</Files>
```

---

## File: `vscode/extensions/wp-fs/extension.js`

> This is a Web extension that registers `wp:` scheme and uses the PHP API. For VS Code Web you must include this in the `extensions` folder (follow `vscode-web` docs to add web extensions).

```js
// extension.js - minimal Web extension (UMD style)
(function () {
  const vscode = acquireVsCodeApi ? acquireVsCodeApi() : (typeof acquireVsCodeApi === 'function' ? acquireVsCodeApi() : null);
  // In VS Code Web extension runtime, import via the official API. This file is illustrative.

  const apiBase = '/api/fs.php';
  const apiKey = '<INSERT_API_KEY_IN_CLIENT>';

  function apiUrl(action, path, target) {
    const params = new URLSearchParams({ action: action, path: path || '.' });
    if (target) params.append('target', target);
    return apiBase + '?' + params.toString();
  }

  class WPFS {
    constructor() {
      this._onDidChange = new (function(){this.event=function(){};})();
    }
    watch(uri, options) { return { dispose() {} }; }
    async stat(uri) {
      const res = await fetch(apiUrl('stat', uri.path), { headers: { 'X-API-KEY': apiKey } });
      if (!res.ok) throw new Error('stat failed');
      const j = await res.json();
      return { type: j.is_dir ? 2 : 1, ctime: j.mtime*1000, mtime: j.mtime*1000, size: j.size };
    }
    async readDirectory(uri) {
      const res = await fetch(apiUrl('list', uri.path), { headers: { 'X-API-KEY': apiKey } });
      if (!res.ok) throw new Error('list failed');
      const j = await res.json();
      return j.map(n => [n.name, n.is_dir ? 2 : 1]);
    }
    async readFile(uri) {
      const res = await fetch(apiUrl('read', uri.path), { headers: { 'X-API-KEY': apiKey } });
      if (!res.ok) throw new Error('read failed');
      const j = await res.json();
      const bytes = Uint8Array.from(atob(j.content_base64), c => c.charCodeAt(0));
      return bytes;
    }
    async writeFile(uri, content) {
      const b64 = btoa(String.fromCharCode(...content));
      const payload = JSON.stringify({ content_base64: b64 });
      const res = await fetch(apiUrl('write', uri.path), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-API-KEY': apiKey }, body: payload });
      if (!res.ok) throw new Error('write failed');
    }
    async createDirectory(uri) { const res = await fetch(apiUrl('mkdir', uri.path), { headers: { 'X-API-KEY': apiKey } }); if (!res.ok) throw new Error('mkdir failed'); }
    async delete(uri) { const res = await fetch(apiUrl('delete', uri.path), { method: 'POST', headers: { 'X-API-KEY': apiKey } }); if (!res.ok) throw new Error('delete failed'); }
    async rename(oldUri, newUri) { const res = await fetch(apiUrl('rename', oldUri.path) + '&target=' + encodeURIComponent(newUri.path), { method: 'POST', headers: { 'X-API-KEY': apiKey } }); if (!res.ok) throw new Error('rename failed'); }
  }

  // registration must happen via the VS Code Web extension activation function
  // See vscode-web documentation how to package web extensions.
  window.registerWpFsProvider = function(registerFn) {
    registerFn('wp', new WPFS());
  }
})();
```

> **Note:** For security, DO NOT hardcode `apiKey` into the client for production. Instead: implement a short-lived JWT issuance flow from a small login page (server side) or restrict by IP and require the API key only in server-to-server calls. The extension above is illustrative for local/staging use.

---

## File: `vscode/README_DEPLOY.md`

```md
# Deploying VS Code Web build + extension

1. Build VS Code Web on your local machine or an environment that supports Node/Yarn:
   - git clone https://github.com/microsoft/vscode
   - yarn
   - yarn web
   - The output directory is `out/vscode-web`.

2. Copy `out/vscode-web` contents to `wpdev.domain.com/public_html/vscode/`.

3. Add your web extension into the `out/vscode-web/extensions/` folder. See VS Code Web docs for web extension packaging. Place `vscode/extensions/wp-fs/extension.js` as a packaged web extension and add its metadata in `extensions.json` if required.

4. Upload `api/fs.php` and `api/.htaccess` to `wpdev.domain.com/public_html/api/`.
   - Upload `api/config.php` outside `public_html` if possible and update the path in `fs.php` to `require` it.

5. Ensure HTTPS is enabled for `wpdev.domain.com`.

6. Test:
   - Open https://wpdev.domain.com/vscode/
   - Open developer console for extension activation logs.
   - From the Command Palette run `vscode.openFolder` with URI `wp:/` or use any provided command to open the WP root.

7. For production, implement a proper auth token issuance (short-lived JWT) rather than embedding the key in the client.
```

---

## File: `README.md` (operational & security summary)

```md
# VS Code Web on Hostinger — Deployment & Security Notes

**High level**: This deployment runs VS Code fully in the browser and uses a PHP API to perform filesystem operations on the server. It is compatible with Hostinger shared hosting.

**Security checklist before enabling for team**:
- Store the API key outside public_html. Require it in `fs.php` by including `../config/api_key.php`.
- Use HTTPS everywhere.
- Backup full WP site + DB before turning on editing.
- Prefer enabling this on a staging clone of production, not the live site.
- Implement audit logs and store them outside webroot.
- Consider IP allow-list or short-lived JWT issuance for devs.
- Disable dangerous actions (delete/rename) until you are confident.

**Operational tips**:
- Keep daily backups and test restores regularly.
- Use optimistic locking: check `stat` (mtime) before writing; reject write if changed — implement in client.
- Rotate the API key monthly or after any team changes.

**If you want me to build the ZIP**: I can assemble a ready-to-upload ZIP containing `vscode/` (placeholder), `api/` and deployment notes. I will not include the built `out/vscode-web` files due to size — you must build `yarn web` locally, or I can provide a script that helps with customization if you provide build artifacts later.
```

---

## Next steps I can do for you

- Produce the **ZIP** with `api/` and `vscode/extensions/wp-fs/` plus README (does not include the large `out/vscode-web`).
- Optionally, build a **small JWT login endpoint** (PHP) so the client gets a short-lived token (safer than embedding API key).
- Create a **Monaco-based lightweight** preview page for quick code review (if you want a faster alternative).

---

_End of package document._

