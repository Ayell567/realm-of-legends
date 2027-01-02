<?php
require_once __DIR__ . '/includes/auth.php';
$loggedIn = isLoggedIn();
$loggedOut = !$loggedIn && (($_GET['logged_out'] ?? '') === '1');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Realm of Legends: The Lost Kingdom — explore four perilous regions, battle bosses, and reclaim the realm.">
    <title>Realm of Legends | The Lost Kingdom</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=<?= @filemtime(__DIR__ . '/css/style.css') ?: 1 ?>">
</head>
<body class="landing-body">
    <div class="page-shell">
        <header class="site-header">
            <a class="brand" href="index.php" aria-label="Realm of Legends home">
                <span class="brand-mark" aria-hidden="true">R</span>
                <span>Realm <strong>of Legends</strong></span>
            </a>

            <nav class="main-nav" aria-label="Main navigation">
                <a class="active" href="index.php">Home</a>
                <a href="#game">Features</a>
                <a href="#realms">Realms</a>
                <a href="#controls">Controls</a>
                <a href="leaderboard.php">Legends</a>
                <?php if ($loggedIn): ?>
                    <a href="character/dashboard.php">Dashboard</a>
                    <a href="game/index.php">World</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php">Register</a>
                <?php endif; ?>
            </nav>

            <a class="header-action" href="<?= $loggedIn ? 'character/dashboard.php' : 'login.php' ?>">
                <?= $loggedIn ? 'Continue' : 'Play now' ?>
            </a>
        </header>

        <?php if ($loggedOut): ?>
            <div class="status-banner" id="logout-banner" role="status">
                <div class="status-banner-content">
                    <span>You have been logged out safely.</span>
                    <a class="status-banner-link" href="login.php">Log in again</a>
                </div>
                <button class="status-banner-close" type="button" id="logout-banner-close" aria-label="Dismiss notification">&times;</button>
            </div>
        <?php endif; ?>

        <main>
            <section class="hero" id="enter">
                <div class="hero-copy">
                    <p class="eyebrow"><span></span> The Lost Kingdom</p>
                    <h1>Forge your <em>legend.</em></h1>
                    <p class="intro">
                        Venture from the peaceful paths of Emerald Village into Shadow Forest,
                        brave the cursed halls of Dark Ruins, and challenge the Infernal Regent
                        inside the Ashen Citadel.
                    </p>
                    <div class="hero-actions">
                        <a class="button button-primary" href="<?= $loggedIn ? 'game/index.php' : 'login.php' ?>">
                            <?= $loggedIn ? 'Continue adventure' : 'Enter the realm' ?>
                        </a>
                        <a class="button button-secondary" href="#realms">
                            <span aria-hidden="true">▶</span> Explore realms
                        </a>
                    </div>
                    <div class="hero-stats" aria-label="Game highlights">
                        <div><strong>54</strong><span>Maps &amp; 9 Regions</span></div>
                        <div><strong>+10</strong><span>Blacksmith Gear Forge</span></div>
                        <div><strong>10</strong><span>Ancient Puzzles</span></div>
                    </div>
                </div>

                <div class="hero-art" aria-label="Fantasy realm artwork">
                    <div class="sun"></div>
                    <div class="mountains mountains-back"></div>
                    <div class="mountains mountains-front"></div>
                    <div class="hero-silhouette">
                        <div class="cape"></div>
                        <div class="head"></div>
                        <div class="body"></div>
                        <div class="sword"></div>
                        <div class="shield"></div>
                    </div>
                    <div class="floating-card">
                        <span class="status-dot"></span>
                        <div>
                            <small>Realm status</small>
                            <strong>All 54 maps open</strong>
                        </div>
                    </div>
                </div>
            </section>

            <section class="feature-strip" id="game" aria-label="Game features">
                <article>
                    <span class="feature-icon" aria-hidden="true">⚔</span>
                    <div><h2>Tactical combat</h2><p>Master Power Strike cooldowns, potions, and boss patterns</p></div>
                </article>
                <article>
                    <span class="feature-icon" aria-hidden="true">♜</span>
                    <div><h2>Gear &amp; progression</h2><p>Earn gold, equip weapons and shields, and level up stats</p></div>
                </article>
                <article>
                    <span class="feature-icon" aria-hidden="true">◆</span>
                    <div><h2>Boss-gated realms</h2><p>Unlock Dark Ruins and Ashen Citadel with persistent progress</p></div>
                </article>
            </section>

            <section class="content-section" id="realms">
                <p class="eyebrow"><span></span> Four interconnected regions</p>
                <h2>From sanctuary to volcanic fortress.</h2>
                <div class="realm-grid">
                    <article class="realm-card realm-safe">
                        <span class="realm-tier">Level 1 · Safe</span>
                        <h3>Emerald Village</h3>
                        <p>Speak with the Village Elder to accept your first quest and visit the Merchant for potions, blades, and shields.</p>
                    </article>
                    <article class="realm-card realm-normal">
                        <span class="realm-tier">Level 2 · Normal</span>
                        <h3>Shadow Forest</h3>
                        <p>Clear out Forest Slimes for <em>Pembersihan Hutan</em> and defeat the Wild Goblin to unlock the ancient portal.</p>
                    </article>
                    <article class="realm-card realm-hard">
                        <span class="realm-tier">Level 3 · Hard</span>
                        <h3>Dark Ruins</h3>
                        <p>Navigate poison pools and spike traps, claim hidden treasure, and overcome the Shadow Knight and Ruins Warden.</p>
                    </article>
                    <article class="realm-card realm-nightmare">
                        <span class="realm-tier">Level 4 · Nightmare</span>
                        <h3>Ashen Citadel</h3>
                        <p>Survive cursed embers, Ashen Sentinels, and Magma Wyrms to face the Infernal Regent for the fate of the kingdom.</p>
                    </article>
                </div>
            </section>

            <section class="content-section controls-section" id="controls">
                <p class="eyebrow"><span></span> Ready to play</p>
                <h2>Simple keyboard controls, instant adventure.</h2>
                <div class="landing-controls">
                    <div><kbd>WASD / Arrows</kbd><span>Move across the world</span></div>
                    <div><kbd>E</kbd><span>Talk to NPCs, challenge bosses &amp; open chests</span></div>
                    <div><kbd>I</kbd><span>Manage inventory &amp; equipment</span></div>
                    <div><kbd>M</kbd><span>Toggle synthesized Web Audio SFX</span></div>
                </div>
            </section>
        </main>
    </div>
    <?php if ($loggedOut): ?>
        <script>
            (() => {
                const banner = document.getElementById('logout-banner');
                const closeBtn = document.getElementById('logout-banner-close');
                if (closeBtn && banner) {
                    closeBtn.addEventListener('click', () => {
                        banner.hidden = true;
                        if (window.history && window.history.replaceState) {
                            const url = new URL(window.location.href);
                            url.searchParams.delete('logged_out');
                            window.history.replaceState({}, '', url.pathname + url.search + url.hash);
                        }
                    });
                }
            })();
        </script>
    <?php endif; ?>
</body>
</html>
