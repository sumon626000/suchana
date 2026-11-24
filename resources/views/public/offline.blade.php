<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0a7a4b">
<title>অফলাইন — সুচনা SMTTI</title>
<link rel="icon" href="/images/logo-suchana.jpg">
<link rel="apple-touch-icon" href="/images/pwa/apple-touch-icon.png">
<style>
  :root{--green:#0a7a4b;--text:#12202f;--muted:#5a6b7d;--bg:#f6f8fb;--surface:#fff;--line:#e2e8f0}
  *{box-sizing:border-box;margin:0;padding:0}
  body{min-height:100vh;display:grid;place-items:center;padding:24px;font-family:'Hind Siliguri',system-ui,sans-serif;background:
    radial-gradient(700px 320px at 15% -10%,rgba(10,122,75,.16),transparent 60%),
    radial-gradient(600px 280px at 90% 110%,rgba(27,63,160,.12),transparent 55%),
    var(--bg);color:var(--text)}
  .card{width:min(420px,100%);background:var(--surface);border:1px solid var(--line);border-radius:20px;padding:28px 24px;text-align:center;box-shadow:0 22px 48px -28px rgba(18,32,47,.35)}
  .logo{width:72px;height:72px;object-fit:contain;margin:0 auto 16px;border-radius:16px;background:#fff;padding:6px;border:1px solid var(--line)}
  h1{font-size:22px;line-height:1.3;margin-bottom:8px}
  p{color:var(--muted);font-size:15px;line-height:1.55;margin-bottom:18px}
  .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 22px;border-radius:999px;font-weight:700;font-size:15px;background:var(--green);color:#fff;border:0;cursor:pointer;text-decoration:none}
  .hint{margin-top:14px;font-size:12px;color:var(--muted)}
</style>
</head>
<body>
  <div class="card">
    <img class="logo" src="/images/pwa/icon-192.png" alt="Suchana">
    <h1>আপনি এখন অফলাইন</h1>
    <p>ইন্টারনেট সংযোগ নেই। কিছু আগে দেখা পেজ ক্যাশে থেকে খোলা যেতে পারে। সংযোগ ফিরলে আবার চেষ্টা করুন।</p>
    <button class="btn" type="button" onclick="location.reload()">আবার চেষ্টা করুন</button>
    <div class="hint">সুচনা SMTTI · Progressive Web App</div>
  </div>
</body>
</html>
