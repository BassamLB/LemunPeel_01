<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#17150f">
    <title>Offline · Lemun Peel</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #fffdf3; color: #17150f; font-family: ui-sans-serif, system-ui, sans-serif; text-align: center; padding: 24px; }
        img { width: 96px; height: 96px; }
        h1 { font-family: Georgia, serif; font-size: 32px; margin: 24px 0 8px; }
        p { color: #17150fa6; max-width: 360px; margin: 0 auto 24px; }
        button { background: #17150f; color: #ffe245; border: 0; border-radius: 999px; padding: 12px 24px; font-size: 15px; cursor: pointer; }
    </style>
</head>
<body>
    <main>
        <img src="/favicon.svg" alt="">
        <h1>You're offline</h1>
        <p>Lemun Peel needs a connection to load your latest tasks, shoots and approvals. Anything you were typing is still on the page you came from.</p>
        <button onclick="location.reload()">Try again</button>
    </main>
</body>
</html>
