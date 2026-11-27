<?php
$error = $error ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | DragonFly Swimming Club</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/login.css">

    
</head>

<body>

<div class="login-wrapper">

    <!-- ==============================
         BRAND PANEL
    ============================== -->

    <section class="brand-panel">

        <div class="brand-content">

            <!-- BRAND -->
            <div class="brand-logo">

                <div class="brand-mark">
                    DF
                </div>

                <div class="brand-name">
                    <strong>DRAGONFLY</strong>
                    <span>SWIMMING CLUB</span>
                </div>

            </div>

            <!-- HERO -->
            <div class="brand-hero">

                <div class="hero-label">
                    <span class="dot"></span>
                    Swimming Club Management
                </div>

                <h1>
                    Make Waves.<br>
                    <span>Build Champions.</span>
                </h1>

                <p>
                    More than swimming. A journey to build skills,
                    confidence, discipline, and character through every stroke.
                </p>

            </div>

            <!-- VISUAL -->
            <div class="swimming-visual">

                <div class="water-line"></div>
                <div class="water-line"></div>
                <div class="water-line"></div>

                <div class="swim-circle"></div>

                <div class="swim-number">
                    DF
                </div>

            </div>

        </div>

        <!-- BRAND FOOTER -->
        <div class="brand-footer">

            <p>
                Designed for growth.<br>
                <strong>Built for every swimmer.</strong>
            </p>

            <div class="footer-indicator">
                <span></span>
                DRAGONFLY COMMUNITY
            </div>

        </div>

    </section>


    <!-- ==============================
         LOGIN PANEL
    ============================== -->

    <section class="login-panel">

        <div class="login-container">

        <a href="<?= APP_URL ?>/index.php" class="back-to-public">
            <span>←</span>
            <span>Back to Website</span>
        </a>

            <!-- HEADER -->
            <div class="login-top">

                <div class="welcome">
                    Welcome Back
                </div>

                <h2>Sign in to your account</h2>

                <p>
                    Enter your credentials to access the
                    DragonFly Swimming Club dashboard.
                </p>

            </div>


            <!-- ERROR -->
            <?php if ($error): ?>

                <div class="login-error">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>


            <!-- FORM -->
            <form method="POST" action="login.php">

                <div class="form-group">

                    <label for="identity" class="form-label">
                        Username or Email
                    </label>

                    <input
                        type="text"
                        id="identity"
                        name="identity"
                        class="form-control-custom"
                        placeholder="Enter your username or email"
                        required
                        autocomplete="username"
                    >

                </div>


                <div class="form-group">

                    <label for="password" class="form-label">
                        Password
                    </label>

                    <div class="input-wrapper">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control-custom password-input"
                            placeholder="Enter your password"
                            required
                            autocomplete="current-password"
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            id="togglePassword"
                        >
                            SHOW
                        </button>

                    </div>

                </div>


                <div class="login-options">

                    <label class="remember-label">
                        <input type="checkbox" name="remember">
                        <span>Remember me</span>
                    </label>

                    <a href="#" class="forgot-link">
                        Forgot password?
                    </a>

                </div>


                <button type="submit" class="btn-login">

                    <span>Sign In to Dashboard</span>

                    <span class="btn-arrow">
                        →
                    </span>

                </button>

            </form>


            <!-- SECURITY -->
            <div class="security-info">

                <div class="security-icon">
                    ✓
                </div>

                <span>Your connection is protected and secure</span>

            </div>


            <!-- FOOTER -->
            <div class="login-footer">

                <p>
                    &copy; <?= date('Y') ?>
                    <strong>DragonFly Swimming Club</strong>
                </p>

                <p class="mt-2">
                    Swimming • Discipline • Growth
                </p>

            </div>

        </div>

    </section>

</div>


<script>
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    togglePassword.addEventListener('click', function () {

        const isPassword = passwordInput.type === 'password';

        passwordInput.type = isPassword ? 'text' : 'password';

        togglePassword.textContent = isPassword ? 'HIDE' : 'SHOW';

    });
</script>

</body>
</html>