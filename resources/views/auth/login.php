<?php
// resources/views/auth/login.php
// Floating Centered Split-Card Authentication Interface with Video Background for Global College
?>
<!DOCTYPE html>
<html lang="<?= e($_SESSION['locale'] ?? 'en') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(__('login') ?? 'Sign In') ?> — Global College Ambo Clearance Portal</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: linear-gradient(135deg, #eef2f7 0%, #e2e8f0 50%, #d8e1ea 100%);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            -webkit-font-smoothing: antialiased;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
            overflow-x: hidden;
        }
        .auth-bg-video {
            position: fixed;
            top: 50%; left: 50%;
            min-width: 100%; min-height: 100%;
            width: auto; height: auto;
            z-index: 0;
            transform: translate(-50%, -50%);
            object-fit: cover;
            pointer-events: none;
        }
        .auth-bg-overlay {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            z-index: 1;
            pointer-events: none;
        }
        .auth-card-container {
            width: 100%;
            max-width: 1060px;
            min-height: 640px;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.35), 0 10px 25px -5px rgba(0, 0, 0, 0.2);
            display: flex;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.85);
            position: relative;
            z-index: 2;
        }
        .auth-brand-col {
            flex: 1.15;
            background: #111522;
            color: #ffffff;
            padding: 44px 48px;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
        }
        .auth-geometric-hourglass {
            position: absolute;
            top: 155px;
            right: 42px;
            width: 110px;
            height: 215px;
            z-index: 1;
            filter: drop-shadow(0 8px 20px rgba(0, 0, 0, 0.35));
            pointer-events: none;
        }
        .auth-brand-header {
            display: flex;
            align-items: center;
            gap: 14px;
            z-index: 2;
            margin-bottom: 24px;
        }
        .institutional-crest {
            width: 44px;
            height: 44px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
        }
        .brand-title-group h1 { font-size: 1.25rem; font-weight: 700; color: #ffffff; line-height: 1.2; letter-spacing: -0.01em; }
        .brand-title-group p { font-size: 0.8rem; color: #8b9cb3; font-weight: 500; margin-top: 2px; }
        .auth-brand-body { z-index: 2; max-width: 480px; }
        .auth-hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 13px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            color: #d1d5db;
            margin-bottom: 18px;
        }
        .auth-brand-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 2.35rem;
            font-weight: 700;
            line-height: 1.15;
            color: #f2ede4;
            margin-bottom: 14px;
            letter-spacing: -0.01em;
            max-width: 380px;
        }
        .auth-brand-desc {
            font-size: 0.85rem;
            line-height: 1.5;
            color: #8b9cb3;
            margin-bottom: 24px;
            max-width: 410px;
        }
        .auth-features-list { display: flex; flex-direction: column; gap: 14px; max-width: 450px; }
        .auth-feature-item { display: flex; align-items: flex-start; gap: 13px; }
        .auth-feature-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(226, 194, 130, 0.35);
            box-shadow: 0 0 16px rgba(226, 194, 130, 0.22), inset 0 0 8px rgba(226, 194, 130, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #e5c382;
            flex-shrink: 0;
        }
        .auth-feature-text h4 { font-size: 0.885rem; font-weight: 700; color: #ffffff; margin-bottom: 2px; }
        .auth-feature-text p { font-size: 0.775rem; color: #8294a8; line-height: 1.35; }
        .auth-form-col {
            flex: 1;
            background: #ffffff;
            padding: 44px 48px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
        }
        .auth-lang-pills {
            position: absolute;
            top: 28px;
            right: 32px;
            display: flex;
            gap: 8px;
        }
        .lang-pill {
            padding: 5px 14px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            background: transparent;
            color: #64748b;
            border: 1px solid transparent;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .lang-pill:hover { color: #0f172a; }
        .lang-pill.active {
            background: #f1f5f9;
            color: #0f1e36;
            border: 1px solid #cbd5e1;
            font-weight: 700;
        }
        .auth-form-col-inner { width: 100%; max-width: 380px; margin: 0 auto; }
        .auth-form-header { margin-bottom: 28px; }
        .auth-form-header h3 { font-size: 1.85rem; font-weight: 800; color: #0f1e36; letter-spacing: -0.02em; margin-bottom: 6px; }
        .auth-form-header p { font-size: 0.875rem; color: #64748b; }
        .form-group-custom { margin-bottom: 16px; }
        .form-label-custom { display: block; font-size: 0.825rem; font-weight: 600; color: #334155; margin-bottom: 7px; }
        .input-pill-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            background: #edf2f7;
            border: 1px solid #dce4ed;
            border-radius: 12px;
            transition: all 0.2s ease;
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.03);
        }
        .input-pill-wrapper:focus-within {
            background: #ffffff;
            border-color: #1b3860;
            box-shadow: 0 0 0 3px rgba(27, 56, 96, 0.12);
        }
        .input-pill-icon {
            position: absolute;
            left: 15px;
            color: #8a99a8;
            display: flex;
            align-items: center;
            pointer-events: none;
        }
        .input-pill {
            width: 100%;
            height: 48px;
            padding: 0 18px 0 46px;
            background: transparent;
            border: none;
            outline: none;
            font-family: inherit;
            font-size: 0.9rem;
            color: #0f172a;
        }
        .input-pill::placeholder { color: #94a3b8; font-size: 0.85rem; }
        .forgot-link-wrapper {
            display: flex;
            justify-content: flex-end;
            margin-top: 8px;
            margin-bottom: 24px;
        }
        .forgot-link {
            font-size: 0.8rem;
            font-weight: 600;
            color: #2563eb;
            text-decoration: none;
            transition: color 0.2s ease;
        }
        .forgot-link:hover { color: #1d4ed8; text-decoration: underline; }
        .btn-pill-dark {
            width: 100%;
            height: 50px;
            border-radius: 9999px;
            background: linear-gradient(135deg, #1b3860 0%, #102542 100%);
            color: #ffffff;
            border: none;
            font-family: inherit;
            font-size: 0.925rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            cursor: pointer;
            text-decoration: none;
            box-shadow: 0 10px 22px -3px rgba(16, 37, 66, 0.4);
            transition: all 0.2s ease;
        }
        .btn-pill-dark:hover {
            background: linear-gradient(135deg, #244675 0%, #142e52 100%);
            box-shadow: 0 12px 26px -3px rgba(16, 37, 66, 0.5);
            transform: translateY(-1px);
        }
        @media (max-width: 960px) {
            body { padding: 16px; }
            .auth-card-container { flex-direction: column; max-width: 500px; }
            .auth-brand-col { padding: 36px 28px; }
            .auth-geometric-hourglass { display: none; }
            .auth-brand-title { font-size: 2rem; }
            .auth-form-col { padding: 56px 28px 36px; }
        }
    </style>
</head>
<body>

<video class="auth-bg-video" autoplay muted loop playsinline>
    <source src="/assets/videos/background_video.mp4" type="video/mp4">
</video>
<div class="auth-bg-overlay"></div>

<div class="auth-card-container">
    <div class="auth-brand-col">
        <svg class="auth-geometric-hourglass" viewBox="0 0 120 230" fill="none">
            <polygon points="0,5 120,5 60,115" fill="#FFFFFF" />
            <polygon points="60,115 120,225 0,225" fill="#FFFFFF" />
        </svg>

        <div class="auth-brand-header">
            <div class="institutional-crest">
                <i data-lucide="graduation-cap" style="width:24px; height:24px;"></i>
            </div>
            <div class="brand-title-group">
                <h1><?= e(__('app_name')) ?></h1>
                <p><?= e(__('campus_title')) ?></p>
            </div>
        </div>

        <div class="auth-brand-body">
            <div class="auth-hero-badge">
                <i data-lucide="shield-check" style="width:14px; height:14px; color:#e5c382;"></i>
                <span><?= e(__('official_digital_service')) ?></span>
            </div>

            <h2 class="auth-brand-title"><?= e(__('app_title')) ?></h2>

            <p class="auth-brand-desc">
                <?= e(__('brand_description')) ?>
            </p>

            <div class="auth-features-list">
                <div class="auth-feature-item">
                    <div class="auth-feature-icon">
                        <i data-lucide="workflow" style="width:18px; height:18px;"></i>
                    </div>
                    <div class="auth-feature-text">
                        <h4><?= e(__('feature_1_title')) ?></h4>
                        <p><?= e(__('feature_1_desc')) ?></p>
                    </div>
                </div>

                <div class="auth-feature-item">
                    <div class="auth-feature-icon">
                        <i data-lucide="award" style="width:18px; height:18px;"></i>
                    </div>
                    <div class="auth-feature-text">
                        <h4><?= e(__('feature_2_title')) ?></h4>
                        <p><?= e(__('feature_2_desc')) ?></p>
                    </div>
                </div>

                <div class="auth-feature-item">
                    <div class="auth-feature-icon">
                        <i data-lucide="scale" style="width:18px; height:18px;"></i>
                    </div>
                    <div class="auth-feature-text">
                        <h4><?= e(__('feature_3_title')) ?></h4>
                        <p><?= e(__('feature_3_desc')) ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="auth-form-col">
        <div class="auth-lang-pills">
            <a href="/locale/en" class="lang-pill <?= ($_SESSION['locale'] ?? 'en') === 'en' ? 'active' : '' ?>">English</a>
            <a href="/locale/om" class="lang-pill <?= ($_SESSION['locale'] ?? 'en') === 'om' ? 'active' : '' ?>">Afaan Oromoo</a>
            <a href="/locale/am" class="lang-pill <?= ($_SESSION['locale'] ?? 'en') === 'am' ? 'active' : '' ?>">አማርኛ</a>
        </div>

        <div class="auth-form-col-inner">
            <div class="auth-form-header">
                <h3><?= e(__('sign_in_to_account')) ?></h3>
                <p><?= e(__('enter_credentials')) ?></p>
            </div>

            <form method="POST" action="/login" id="loginForm">
                <?= class_exists('\\App\\Helpers\\Csrf') ? \App\Helpers\Csrf::field() : (function_exists('csrf_field') ? csrf_field() : '') ?>

                <div class="form-group-custom">
                    <label class="form-label-custom" for="username">
                        <?= e(__('username_or_email')) ?> <span style="color:#ef4444;">*</span>
                    </label>
                    <div class="input-pill-wrapper">
                        <span class="input-pill-icon">
                            <i data-lucide="user-round" style="width:18px; height:18px;"></i>
                        </span>
                        <input type="text" id="username" name="username" class="input-pill" required 
                               placeholder="<?= e(__('username_placeholder')) ?>" autocomplete="username">
                    </div>
                </div>

                <div class="form-group-custom" style="margin-bottom:0;">
                    <label class="form-label-custom" for="password">
                        <?= e(__('password')) ?> <span style="color:#ef4444;">*</span>
                    </label>
                    <div class="input-pill-wrapper">
                        <span class="input-pill-icon">
                            <i data-lucide="lock-keyhole" style="width:18px; height:18px;"></i>
                        </span>
                        <input type="password" id="password" name="password" class="input-pill" required 
                               placeholder="<?= e(__('password_placeholder')) ?>" autocomplete="current-password">
                    </div>
                </div>

                <div class="forgot-link-wrapper">
                    <a href="/password/reset" class="forgot-link">
                        <?= e(__('forgot_password')) ?>
                    </a>
                </div>

                <button type="submit" class="btn-pill-dark" id="submitLoginBtn">
                    <i data-lucide="arrow-right" style="width:18px; height:18px;"></i>
                    <span><?= e(__('sign_in_btn')) ?></span>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();
</script>
</body>
</html>
