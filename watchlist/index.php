<?php
session_start();
require_once '/var/www/db-config.php';
$userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: null;
$_SESSION['watchlist_csrf'] ??= bin2hex(random_bytes(32));
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function savedShows($pdo, $userId) {
    if (!$userId) return [];
    $q = $pdo->prepare('SELECT anime_id, watch_status FROM WatchList WHERE user_id = ?');
    $q->execute([$userId]);
    return $q->fetchAll(PDO::FETCH_KEY_PAIR);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    try {
        if (!$userId) { http_response_code(401); throw new InvalidArgumentException('Sign in or register first.'); }
        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body) || !hash_equals($_SESSION['watchlist_csrf'], (string)($body['csrf'] ?? ''))) { http_response_code(403); throw new InvalidArgumentException('Refresh the page and try again.'); }
        $id = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $action = $body['action'] ?? '';
        $status = $body['status'] ?? '';
        if (!$id || !in_array($action, ['add','update','remove'], true) || ($action === 'update' && !in_array($status, ['Plan to Watch','Watching','Completed'], true))) { http_response_code(400); throw new InvalidArgumentException('Invalid request.'); }
        $pdo->beginTransaction();
        // Serialize changes for the same user, even if the unique index is absent.
        $q = $pdo->prepare('SELECT User_id FROM Users WHERE User_id = ? FOR UPDATE');
        $q->execute([$userId]);
        if (!$q->fetchColumn()) throw new InvalidArgumentException('Account not found.');
        $q = $pdo->prepare('SELECT Anime_id FROM Anime WHERE Anime_id = ?');
        $q->execute([$id]);
        if (!$q->fetchColumn()) throw new InvalidArgumentException('Anime not found.');
        $before = savedShows($pdo, $userId);
        if ($action === 'add' && !isset($before[$id])) {
            $q = $pdo->prepare('INSERT INTO WatchList (user_id, anime_id, watch_status, date_added, last_updated) VALUES (?, ?, ?, CURRENT_DATE, CURRENT_DATE)');
            $q->execute([$userId, $id, 'Plan to Watch']);
        } elseif ($action === 'update') {
            if (!isset($before[$id])) throw new InvalidArgumentException('Add the anime first.');
            $q = $pdo->prepare('UPDATE WatchList SET watch_status = ?, last_updated = CURRENT_DATE WHERE user_id = ? AND anime_id = ?');
            $q->execute([$status, $userId, $id]);
        } elseif ($action === 'remove') {
            $q = $pdo->prepare('DELETE FROM WatchList WHERE user_id = ? AND anime_id = ?');
            $q->execute([$userId, $id]);
        }
        $saved = savedShows($pdo, $userId);
        $pdo->commit();
        echo json_encode(['ok'=>true,'saved'=>(object)$saved,'celebrate'=>$action === 'update' && $status === 'Completed' && ($before[$id] ?? '') !== 'Completed']);
    } catch (InvalidArgumentException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if (http_response_code() < 400) http_response_code(400);
        echo json_encode(['ok'=>false,'message'=>$e->getMessage()]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log($e->getMessage()); http_response_code(500);
        echo json_encode(['ok'=>false,'message'=>'Unable to save. Please try again.']);
    }
    exit;
}
$rows = $pdo->query("SELECT Anime.*, (SELECT GROUP_CONCAT(Genres.genre_name ORDER BY Genres.genre_name) FROM Anime_Genres, Genres WHERE Anime_Genres.anime_id = Anime.Anime_id AND Anime_Genres.genre_id = Genres.Genre_id) AS genres FROM Anime ORDER BY Anime_id")->fetchAll();
$posters = [3=>'naruto',28=>'dragon-ball-z',29=>'one-piece',30=>'darling-in-the-franxx',31=>'code-geass',32=>'steins-gate',33=>'my-hero-academia',34=>'hajime-no-ippo',35=>'tokyo-revengers',36=>'slam-dunk',37=>'re-zero',38=>'initial-d',39=>'berserk',40=>'sword-art-online',41=>'bleach',42=>'cyberpunk-edgerunners',43=>'magi',44=>'violet-evergarden',45=>'frieren',46=>'attack-on-titan',47=>'jujutsu-kaisen',48=>'fullmetal-alchemist',49=>'fire-force',50=>'hunter-x-hunter',51=>'death-note'];
$animeData = [];
foreach ($rows as $a) {
    $animeData[$a['Anime_id']] = ['title'=>$a['Anime_title'],'year'=>$a['Release_year'],'type'=>$a['anime_type'],'episodes'=>$a['episode_count'],'description'=>$a['Description'] ?? ''];
}
$watchList = savedShows($pdo, $userId);
function js($v) { return json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AnimeHub | My WatchList</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- Navigation -->
    <header class="navbar">
        <div class="logo">Anime<span>Hub</span></div>
        <nav>
            <a href="index.php" class="active">My WatchList</a>
    <?php if ($userId): ?>
        <a href="../logout.php">Logout</a>
    <?php else: ?>
        <a href="../login.php">Login</a>
        <a href="../register.php">Register</a>
    <?php endif; ?>
        </nav>
    </header>

    <main class="container">

        <!-- Welcome Banner -->
        <section class="hero">
            <p class="eyebrow">YOUR ANIME UNIVERSE</p>
            <h1>My WatchList</h1>
            <p>Explore anime and build your personal collection.</p>
            <?php if (!$userId): ?><p>Sign in or <a href="../register.php">register</a> to save your shows.</p><?php endif; ?>
        </section>

        <!-- WatchList Statistics -->
        <section class="stats">
            <div class="stat-card">
                <h2 id="totalAnime">0</h2>
                <p>Total Anime</p>
            </div>

            <div class="stat-card">
                <h2 id="watchingAnime">0</h2>
                <p>Watching</p>
            </div>

            <div class="stat-card">
                <h2 id="completedAnime">0</h2>
                <p>Completed</p>
            </div>
        </section>

        <!-- Anime Collection -->
        <section class="collection">

            <div class="section-header">
                <h2>Explore Anime</h2>
                <input
                    type="search"
                    id="animeSearch"
                    placeholder="Search your anime..."
                    aria-label="Search anime">
            </div>

            <div class="filters">
                <button type="button"
                        class="selected"
                        data-filter="All Anime">
                    All Anime
                </button>

                <button type="button" data-filter="Watching">
                    Watching
                </button>

                <button type="button" data-filter="Completed">
                    Completed
                </button>

                <button type="button" data-filter="Plan to Watch">
                    Plan to Watch
                </button>
            </div>

            <div class="anime-grid" id="animeGrid">

                <?php foreach ($rows as $anime): $id = (int)$anime['Anime_id']; ?>
                <article class="anime-card" data-id="<?= $id ?>" data-title="<?= h($anime['Anime_title']) ?>">
                    <?php if (isset($posters[$id]) && is_file(__DIR__.'/images/'.$posters[$id].'.jpg')): ?>
                    <img src="images/<?= h($posters[$id]) ?>.jpg" alt="<?= h($anime['Anime_title']) ?> poster" class="anime-poster" loading="lazy">
                    <?php endif; ?>
                    <div class="card-content">
                        <h3><?= h($anime['Anime_title']) ?></h3>
                        <div class="anime-tags"><?php foreach (explode(",", $anime["genres"] ?? "Uncategorized") as $genre): ?><span><?= h(trim($genre)) ?></span><?php endforeach; ?></div>
                        <p class="anime-meta"><?= h($anime['Release_year']) ?> · <?= h($anime['episode_count']) ?> Episodes</p>
                        <p class="anime-description"><?= h($anime['Description']) ?></p>
                        <span class="status" hidden></span>
                        <button type="button" class="view-button" onclick="showAnimeDetails(<?= $id ?>)">View Details</button>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <p id="emptyMessage" hidden>
                No anime match your search or filter.
            </p>

        </section>

        <!-- Manage WatchList -->
        <section class="add-section">
            <h2>Build Your WatchList</h2>
            <p>
                Explore anime, add your favorites,
                and track your progress.
            </p>

            <p id="saveNotice" aria-live="polite"></p>

            <a href="#animeGrid" class="add-button">
                Manage WatchList
            </a>
        </section>

    </main>

    <!-- Anime Details Popup -->
    <div id="animeModal"
         class="anime-modal"
         hidden
         role="dialog"
         aria-modal="true"
         aria-labelledby="modalTitle">

        <div class="modal-content">

            <button type="button"
                    class="close-button"
                    onclick="closeAnime()"
                    aria-label="Close details">
                &times;
            </button>

            <h2 id="modalTitle"></h2>

            <p id="modalInfo"></p>

            <button id="addAnimeButton"
                    class="add-button"
                    type="button"
                    onclick="addToWatchList()">
                + Add to WatchList
            </button>

            <div id="statusControls" hidden>
                <label for="watchStatus">Watch Status</label>

                <select id="watchStatus">
                    <option value="Plan to Watch">
                        Plan to Watch
                    </option>
                    <option value="Watching">
                        Watching
                    </option>
                    <option value="Completed">
                        Completed
                    </option>
                </select>

                <button type="button"
                        class="view-button"
                        onclick="updateWatchStatus()">
                    Update Status
                </button>

                <button type="button"
                        onclick="removeFromWatchList()">
                    Remove from WatchList
                </button>
            </div>

            <p id="modalMessage" aria-live="polite"></p>

        </div>
    </div>

    <dialog id="completedPopup" style="background:#17112d;color:white;border:2px solid #9b5cff;border-radius:18px;padding:32px;text-align:center;box-shadow:0 0 40px #9b5cff88">
        <div style="font-size:48px">🏆</div><p>ANIME COMPLETED</p><h2>Mission Accomplished!</h2>
        <p id="completedAnimeTitle"></p>
        <button class="view-button" onclick="document.getElementById('completedPopup').close()">Awesome!</button>
    </dialog>
    <script>
        const animeData = <?= js((object)$animeData) ?>;
        let watchList = <?= js((object)$watchList) ?>;
        const csrf = <?= js($_SESSION['watchlist_csrf']) ?>;
        let busy = false;
        let selectedAnimeId = null;
        let activeFilter = "All Anime";

        const modal = document.getElementById("animeModal");
        const addButton = document.getElementById("addAnimeButton");
        const statusControls = document.getElementById("statusControls");
        const statusSelect = document.getElementById("watchStatus");
        const modalMessage = document.getElementById("modalMessage");

        function showAnimeDetails(id) {
            const anime = animeData[id];

            if (!anime) return;

            selectedAnimeId = String(id);

            document.getElementById("modalTitle").textContent =
                anime.title;

            document.getElementById("modalInfo").textContent =
                "Released: " + anime.year +
                "\nType: " + anime.type +
                (anime.episodes
                    ? "\nEpisodes: " + anime.episodes
                    : "") +
                "\n\n" + anime.description;

            modalMessage.textContent = "";

            updateModalControls();

            modal.hidden = false;
            document.body.style.overflow = "hidden";
            modal.querySelector(".close-button").focus();
        }

        function closeAnime() {
            modal.hidden = true;
            document.body.style.overflow = "";
            selectedAnimeId = null;
        }

        function updateModalControls() {
            if (selectedAnimeId === null) return;

            const currentStatus = watchList[selectedAnimeId];

            if (currentStatus) {
                addButton.hidden = true;
                statusControls.hidden = false;
                statusSelect.value = currentStatus;
            } else {
                addButton.hidden = false;
                statusControls.hidden = true;
            }
        }

        async function changeWatchList(action) {
            if (selectedAnimeId === null || busy) return;
            const id = selectedAnimeId;
            busy = true;
            try {
            const response = await fetch(window.location.pathname, {
                    method: 'POST', headers: {'Content-Type':'application/json'},
                    body: JSON.stringify({action, id, status: statusSelect.value, csrf})
                });
                const data = await response.json();
                if (!response.ok || !data.ok) throw new Error(data.message || 'Unable to save.');
                watchList = data.saved;
                updateStats(); updateCards(); updateModalControls();
                modalMessage.textContent = 'WatchList saved!';
                if (data.celebrate) {
                    closeAnime();
                    document.getElementById('completedAnimeTitle').textContent = animeData[id].title;
                    document.getElementById('completedPopup').showModal();
                }
            } catch (error) { modalMessage.textContent = error.message; }
            finally { busy = false; }
        }
        function addToWatchList() { changeWatchList('add'); }
        function updateWatchStatus() { changeWatchList('update'); }
        function removeFromWatchList() { changeWatchList('remove'); }

        function updateStats() {
            const statuses = Object.values(watchList);

            document.getElementById("totalAnime").textContent =
                statuses.length;

            document.getElementById("watchingAnime").textContent =
                statuses.filter(
                    status => status === "Watching"
                ).length;

            document.getElementById("completedAnime").textContent =
                statuses.filter(
                    status => status === "Completed"
                ).length;
        }

        function updateCards() {
            const search = document.getElementById(
                "animeSearch"
            ).value.toLowerCase().trim();

            const cards = document.querySelectorAll(".anime-card");
            let visibleCount = 0;

            cards.forEach(card => {
                const id = card.dataset.id;
                const title = card.dataset.title.toLowerCase();
                const status = watchList[id];

                const matchesSearch = title.includes(search);

                const matchesFilter =
                    activeFilter === "All Anime" ||
                    status === activeFilter;

                const visible =
                    matchesSearch && matchesFilter;

                card.hidden = !visible;

                if (visible) visibleCount++;

                const badge = card.querySelector(".status");

                if (status) {
                    badge.hidden = false;
                    badge.textContent = status;
                } else {
                    badge.hidden = true;
                    badge.textContent = "";
                }
            });

            document.getElementById("emptyMessage").hidden =
                visibleCount > 0;
        }

        // Search
        document.getElementById("animeSearch")
            .addEventListener("input", updateCards);

        // Filters
        document.querySelectorAll(".filters button")
            .forEach(button => {
                button.addEventListener("click", () => {
                    document.querySelectorAll(
                        ".filters button"
                    ).forEach(btn => {
                        btn.classList.remove("selected");
                    });

                    button.classList.add("selected");

                    activeFilter = button.dataset.filter;

                    updateCards();
                });
            });

        // Close popup by clicking the background
        modal.addEventListener("click", event => {
            if (event.target === modal) {
                closeAnime();
            }
        });

        // Close popup using Escape
        document.addEventListener("keydown", event => {
            if (event.key === "Escape" && !modal.hidden) {
                closeAnime();
            }
        });

        // Initial page setup
        updateStats();
        updateCards();
    </script>

</body>
</html>
