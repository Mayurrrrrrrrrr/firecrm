<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../config.php';
Auth::requireRole('admin');

$pixelUrl = APP_URL . '/public/t/pixel.php';
$snippet = sprintf('<script src="%s" async></script>', $pixelUrl);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Integration Hub - FireCRM Admin</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/public/assets/style.css">
    <style>
        .integration-card {
            background: #fff;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .integration-card h3 {
            margin-top: 0;
            color: var(--header-color);
            border-bottom: 2px solid var(--surface-color);
            padding-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .code-block {
            background: #1a1a2e;
            color: #e94560;
            padding: 1rem;
            border-radius: 4px;
            font-family: monospace;
            word-break: break-all;
            position: relative;
            margin: 1rem 0;
        }
        .copy-btn {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            color: #fff;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.8em;
        }
        .copy-btn:hover { background: rgba(255,255,255,0.2); }
        .platform-icon {
            width: 24px;
            height: 24px;
            display: inline-block;
            background-color: var(--surface-color);
            border-radius: 4px;
            text-align: center;
            line-height: 24px;
            font-weight: bold;
            font-size: 14px;
        }
        .step-list {
            padding-left: 1.5rem;
            margin-bottom: 0;
        }
        .step-list li {
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="layout">
        <nav class="sidebar">
            <h2>FireCRM Admin</h2>
            <ul>
                <li><a href="index.php">Overview</a></li>
                <li><a href="users.php">Manage Users</a></li>
                <li><a href="domains.php">Client Domains</a></li>
                <li><a href="integration.php" class="active">Integrations</a></li>
                <li><a href="<?= APP_URL ?>/public/auth/logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="content">
            <header>
                <h1>Client Snippet Integration Hub</h1>
            </header>

            <div class="flash" style="background: #fff3cd; color: #856404; border: 1px solid #ffeeba; margin-bottom: 1rem;">
                <strong>⚠️ Prerequisite:</strong> Before installing the pixel on a client's website, ensure their domain is whitelisted in the <a href="domains.php" style="color:#856404; text-decoration:underline; font-weight:bold;">Client Domains</a> panel.
            </div>

            <!-- Standard HTML -->
            <div class="integration-card">
                <h3><span class="platform-icon">&lt;/&gt;</span> Standard HTML (Raw Snippet)</h3>
                <p>For custom-coded websites (PHP, static HTML, React, etc.). Place this snippet just before the closing <code>&lt;/head&gt;</code> tag on all pages.</p>
                <div class="code-block" id="snippet_raw">
                    <?= htmlspecialchars($snippet) ?>
                    <button class="copy-btn" onclick="copyCode('snippet_raw')">Copy</button>
                </div>
            </div>

            <!-- WordPress -->
            <div class="integration-card">
                <h3><span class="platform-icon" style="color:#0073aa;">W</span> WordPress Plugin (Zero-Code)</h3>
                <p>The easiest method for WordPress clients. No coding required. Simply download this auto-generated plugin and ask the client to upload it.</p>
                <ol class="step-list">
                    <li>Download the plugin `.zip` file below.</li>
                    <li>In the WordPress Admin, go to <strong>Plugins > Add New > Upload Plugin</strong>.</li>
                    <li>Upload the `.zip` file and click <strong>Activate</strong>.</li>
                </ol>
                <div style="margin-top: 1rem;">
                    <a href="<?= APP_URL ?>/public/api/download_wp_plugin.php" class="btn" style="text-decoration:none; display:inline-block;">⬇️ Download WordPress Plugin</a>
                </div>
            </div>

            <!-- Shopify -->
            <div class="integration-card">
                <h3><span class="platform-icon" style="color:#95bf47;">S</span> Shopify Integration</h3>
                <p>Shopify allows custom scripts via their theme files or the new Customer Events settings.</p>
                
                <strong>Method A: Theme Liquid (Recommended)</strong>
                <ol class="step-list">
                    <li>In Shopify Admin, go to <strong>Online Store > Themes</strong>.</li>
                    <li>Click the three dots `...` next to the active theme and select <strong>Edit code</strong>.</li>
                    <li>Open <code>theme.liquid</code>.</li>
                    <li>Paste the Raw Snippet just before the <code>&lt;/head&gt;</code> tag and click Save.</li>
                </ol>

                <br>
                <strong>Method B: Custom Pixels (Customer Events)</strong>
                <ol class="step-list">
                    <li>Go to <strong>Settings > Customer Events</strong>.</li>
                    <li>Click <strong>Add custom pixel</strong>, name it "FireCRM".</li>
                    <li>Under Permission, select <strong>Not Required</strong> or strictly necessary.</li>
                    <li>In the Code section, paste the script loading code below:</li>
                </ol>
                <div class="code-block" id="snippet_shopify">
// Shopify Custom Pixel Code
const script = document.createElement('script');
script.src = '<?= $pixelUrl ?>';
script.async = true;
document.head.appendChild(script);
                    <button class="copy-btn" onclick="copyCode('snippet_shopify')">Copy</button>
                </div>
            </div>

            <!-- Google Tag Manager -->
            <div class="integration-card">
                <h3><span class="platform-icon" style="color:#4285F4;">G</span> Google Tag Manager (GTM)</h3>
                <p>If the client already uses GTM, you can inject the pixel via a Custom HTML tag.</p>
                <ol class="step-list">
                    <li>In the GTM Workspace, click <strong>Tags > New</strong>.</li>
                    <li>Name it "FireCRM Pixel".</li>
                    <li>Click Tag Configuration and select <strong>Custom HTML</strong>.</li>
                    <li>Paste the Raw Snippet into the HTML box.</li>
                    <li>Click Triggering and select the default <strong>All Pages</strong> trigger.</li>
                    <li>Save and <strong>Submit / Publish</strong> the workspace.</li>
                </ol>
            </div>

            <!-- Wix / Squarespace -->
            <div class="integration-card" style="display:flex; gap:2rem;">
                <div style="flex:1;">
                    <h3><span class="platform-icon" style="color:#000;">X</span> Wix</h3>
                    <ol class="step-list">
                        <li>Go to <strong>Settings</strong> in the site's dashboard.</li>
                        <li>Scroll to Advanced and click <strong>Custom Code</strong>.</li>
                        <li>Click <strong>+ Add Custom Code</strong> in the Head section.</li>
                        <li>Paste the Raw Snippet.</li>
                        <li>Select <strong>All Pages</strong> and load code on <strong>Each new page</strong>.</li>
                        <li>Click Apply.</li>
                    </ol>
                </div>
                <div style="flex:1;">
                    <h3><span class="platform-icon" style="color:#000;">SQ</span> Squarespace</h3>
                    <ol class="step-list">
                        <li>Go to <strong>Website > Pages</strong>.</li>
                        <li>Scroll down and click <strong>Website Tools</strong>.</li>
                        <li>Select <strong>Code Injection</strong>.</li>
                        <li>Paste the Raw Snippet into the <strong>Header</strong> section.</li>
                        <li>Click Save at the top left.</li>
                    </ol>
                </div>
            </div>

        </main>
    </div>

    <script>
        function copyCode(elementId) {
            const el = document.getElementById(elementId);
            let text = el.innerText;
            // Remove the "Copy" text from the button that gets captured in innerText
            text = text.replace(/Copy$/, '').trim();
            
            navigator.clipboard.writeText(text).then(() => {
                alert("Copied to clipboard!");
            });
        }
    </script>
</body>
</html>
