<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Realm of Legends - enter a world of adventure, heroes, and ancient kingdoms.">
    <title>Realm of Legends</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="page-shell">
        <header class="site-header">
            <a class="brand" href="/" aria-label="Realm of Legends home">
                <span class="brand-mark" aria-hidden="true">R</span>
                <span>Realm <strong>of Legends</strong></span>
            </a>

            <nav class="main-nav" aria-label="Main navigation">
                <a class="active" href="/">Home</a>
                <a href="#game">Game</a>
                <a href="#heroes">Heroes</a>
                <a href="#community">Community</a>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            </nav>

            <a class="header-action" href="login.php">Play now</a>
        </header>

        <main>
            <section class="hero" id="enter">
                <div class="hero-copy">
                    <p class="eyebrow"><span></span> Season 1 is live</p>
                    <h1>Forge your <em>legend.</em></h1>
                    <p class="intro">
                        Choose a hero, master your abilities, and carve your name
                        into an ever-changing fantasy realm.
                    </p>
                    <div class="hero-actions">
                        <a class="button button-primary" href="login.php">Enter the realm</a>
                        <a class="button button-secondary" href="#heroes">
                            <span aria-hidden="true">▶</span> View heroes
                        </a>
                    </div>
                    <div class="hero-stats" aria-label="Game statistics">
                        <div><strong>12K+</strong><span>Heroes</span></div>
                        <div><strong>8</strong><span>Kingdoms</span></div>
                        <div><strong>24/7</strong><span>Events</span></div>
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
                            <strong>All realms open</strong>
                        </div>
                    </div>
                </div>
            </section>

            <section class="feature-strip" id="game" aria-label="Game features">
                <article>
                    <span class="feature-icon" aria-hidden="true">⚔</span>
                    <div><h2>Epic quests</h2><p>Discover lost kingdoms</p></div>
                </article>
                <article>
                    <span class="feature-icon" aria-hidden="true">♜</span>
                    <div><h2>Build an army</h2><p>Gather allies and allies</p></div>
                </article>
                <article>
                    <span class="feature-icon" aria-hidden="true">◆</span>
                    <div><h2>Claim glory</h2><p>Rise through the ranks</p></div>
                </article>
            </section>

            <section class="content-section" id="heroes">
                <p class="eyebrow"><span></span> Choose your path</p>
                <h2>Every legend begins with a hero.</h2>
            </section>

            <section class="content-section" id="community">
                <p>Join adventurers, form guilds, and shape the realm together.</p>
            </section>
        </main>
    </div>
</body>
</html>
