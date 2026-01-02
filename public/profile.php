<?php
// public/profile.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

// Set Timezone agar akurat (Opsional, jaga-jaga jika di config belum ada)
date_default_timezone_set('Asia/Jakarta'); 

$db = Database::getInstance()->getConnection();
$username = sanitize($_GET['username'] ?? '');

if (empty($username)) {
    require __DIR__ . '/../views/404.php';
    exit;
}

// Get user data
$stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user) {
    require __DIR__ . '/../views/404.php';
    exit;
}

// Log page view
$ip = $_SERVER['REMOTE_ADDR'];
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$referer = $_SERVER['HTTP_REFERER'] ?? '';

// Cek duplicate view hari ini
$checkView = $db->prepare("SELECT id FROM page_views WHERE user_id = ? AND ip_address = ? AND DATE(viewed_at) = CURDATE()");
$checkView->execute([$user['id'], $ip]);

if ($checkView->rowCount() == 0) {
    $stmt = $db->prepare("INSERT INTO page_views (user_id, ip_address, user_agent, referer) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user['id'], $ip, $userAgent, $referer]);
}

// Get active links (FIXED: Menggunakan PHP Date agar sinkron timezone)
$currentDateTime = date('Y-m-d H:i:s');

$stmt = $db->prepare("
    SELECT * FROM links 
    WHERE user_id = ? AND is_active = 1 
    AND (expires_at IS NULL OR expires_at > ?) 
    ORDER BY is_pinned DESC, display_order ASC, created_at DESC
");
// Masukkan $currentDateTime ke parameter query
$stmt->execute([$user['id'], $currentDateTime]);
$links = $stmt->fetchAll();

// Get stats
$stmt = $db->prepare("SELECT COUNT(*) as total FROM page_views WHERE user_id = ? AND DATE(viewed_at) = CURDATE()");
$stmt->execute([$user['id']]);
$todayViews = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM page_views WHERE user_id = ?");
$stmt->execute([$user['id']]);
$totalViews = $stmt->fetch()['total'];

// Get active announcements
$stmt = $db->prepare("SELECT * FROM announcements WHERE is_active = 1 ORDER BY created_at DESC LIMIT 1");
$stmt->execute();
$announcement = $stmt->fetch();

// Determine background style
$bgStyle = '';
if ($user['background_type'] === 'color') {
    $bgStyle = 'background: ' . htmlspecialchars($user['background_value'] ?: '#667eea') . ';';
} elseif ($user['background_type'] === 'gradient') {
    $bgStyle = 'background: ' . htmlspecialchars($user['background_value'] ?: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)') . ';';
} elseif ($user['background_type'] === 'image' && !empty($user['background_value'])) {
    $bgStyle = 'background-image: url(' . htmlspecialchars($user['background_value']) . '); background-size: cover; background-position: center;';
}

$themeColor = $user['theme_color'] ?: '#6366f1';
$fontFamily = $user['font_family'] ?: 'Inter';

// Random quotes
$quotes = [
    "The best time to plant a tree was 20 years ago. The second best time is now.",
    "Don't watch the clock; do what it does. Keep going.",
    "The future belongs to those who believe in the beauty of their dreams.",
    "Success is not final, failure is not fatal: it is the courage to continue that counts.",
    "Believe you can and you're halfway there."
];
$randomQuote = $quotes[array_rand($quotes)];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?> - <?php echo defined('SITE_NAME') ? SITE_NAME : 'BioLink'; ?></title>
    <?php if(file_exists(__DIR__ . '/../includes/pwa-head.php')) require_once __DIR__ . '/../includes/pwa-head.php'; ?>
    <meta name="description" content="<?php echo htmlspecialchars($user['bio'] ?: 'Bio link ' . $user['username']); ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: '<?php echo htmlspecialchars($fontFamily); ?>', system-ui, -apple-system, sans-serif;
            <?php echo $bgStyle; ?>
            min-height: 100vh;
            background-attachment: fixed;
        }
        .link-btn {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            animation: slideUp 0.6s cubic-bezier(0.4, 0, 0.2, 1) backwards;
        }
        .link-btn:hover {
            transform: translateY(-4px) scale(1.01);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .profile-avatar { animation: fadeIn 0.8s ease-out; }
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.9); }
            to { opacity: 1; transform: scale(1); }
        }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.1); }
        ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.3); border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.5); }
        <?php if (!empty($user['custom_css'])) echo $user['custom_css']; ?>
    </style>
</head>
<body class="py-12 px-4 flex flex-col items-center">
    <div class="w-full max-w-md fade-in">        
        <?php if ($announcement): ?>
            <?php 
                $type = $announcement['type'] ?? 'info';
                $annoColor = 'blue';
                if ($type === 'success') $annoColor = 'green';
                elseif ($type === 'warning') $annoColor = 'yellow';
                elseif ($type === 'danger') $annoColor = 'red';
                
                $annoIcon = 'fa-bullhorn';
            ?>
            <div class="mb-8 bg-white/90 backdrop-blur-md rounded-2xl p-4 shadow-xl border-l-4 border-<?php echo $annoColor; ?>-500 transform hover:scale-[1.02] transition duration-300">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <i class="fas <?php echo $annoIcon; ?> text-<?php echo $annoColor; ?>-500 mt-1 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h4 class="font-bold text-gray-800 text-lg"><?php echo htmlspecialchars($announcement['title']); ?></h4>
                        <p class="text-gray-600 mt-1 leading-relaxed"><?php echo htmlspecialchars($announcement['message']); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="text-center mb-10">
            <div class="profile-avatar mb-6 relative inline-block">
                <?php if ($user['avatar']): ?>
                    <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Avatar" class="w-32 h-32 rounded-full border-4 border-white/50 shadow-2xl object-cover">
                <?php else: ?>
                    <div class="w-32 h-32 rounded-full border-4 border-white/50 shadow-2xl bg-gradient-to-br from-indigo-500 via-purple-500 to-pink-500 flex items-center justify-center text-white text-5xl font-bold">
                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($user['status_text']): ?>
                <div class="absolute -bottom-2 -right-2 bg-white px-3 py-1 rounded-full shadow-lg flex items-center transform hover:scale-105 transition">
                    <span class="w-2.5 h-2.5 bg-green-500 rounded-full mr-2 animate-pulse"></span>
                    <span class="text-xs font-bold text-gray-700"><?php echo htmlspecialchars($user['status_text']); ?></span>
                </div>
                <?php endif; ?>
            </div>
            
            <h1 class="text-4xl font-extrabold text-white mb-2 drop-shadow-md tracking-tight">
                <?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?>
            </h1>
            <p class="text-white/80 text-lg font-medium mb-4">@<?php echo htmlspecialchars($user['username']); ?></p>
            
            <?php if ($user['bio']): ?>
            <p class="text-white/90 leading-relaxed max-w-lg mx-auto bg-black/10 backdrop-blur-sm rounded-xl p-4 border border-white/10">
                <?php echo nl2br(htmlspecialchars($user['bio'])); ?>
            </p>
            <?php endif; ?>
        </div>
        
        <div class="grid grid-cols-1 gap-4 mb-8">
            <?php if ($user['show_stats']): ?>
            <div class="bg-white/80 backdrop-blur-md rounded-2xl p-5 shadow-lg border border-white/20 hover:bg-white/90 transition">
                <h3 class="font-bold text-gray-800 mb-4 flex items-center text-sm uppercase tracking-wider">
                    <i class="fas fa-chart-pie mr-2 text-indigo-500"></i> Statistik
                </h3>
                <div class="flex justify-between items-center">
                    <div class="text-center flex-1 border-r border-gray-200">
                        <p class="text-3xl font-black text-gray-800"><?php echo number_format($todayViews); ?></p>
                        <p class="text-xs font-semibold text-gray-500 uppercase mt-1">Hari Ini</p>
                    </div>
                    <div class="text-center flex-1">
                        <p class="text-3xl font-black text-gray-800"><?php echo number_format($totalViews); ?></p>
                        <p class="text-xs font-semibold text-gray-500 uppercase mt-1">Total</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($user['show_quotes']): ?>
            <div class="bg-white/80 backdrop-blur-md rounded-2xl p-5 shadow-lg border border-white/20 hover:bg-white/90 transition flex flex-col justify-center">
                <h3 class="font-bold text-gray-800 mb-2 flex items-center text-sm uppercase tracking-wider">
                    <i class="fas fa-quote-right mr-2 text-pink-500"></i> Quote
                </h3>
                <p class="text-gray-700 italic font-medium leading-relaxed">"<?php echo htmlspecialchars($randomQuote); ?>"</p>
            </div>
            <?php endif; ?>
        </div>
        
        <?php if ($user['spotify_widget'] && $user['spotify_uri']): ?>
        <div class="mb-8 transform hover:scale-[1.02] transition duration-300">
            <iframe style="border-radius:16px; box-shadow: 0 10px 30px rgba(0,0,0,0.2);" src="https://open.spotify.com/embed/<?php echo strpos($user['spotify_uri'], 'track') !== false ? 'track' : 'playlist'; ?>/<?php echo str_replace(['spotify:track:', 'spotify:playlist:'], '', $user['spotify_uri']); ?>?utm_source=generator&theme=0" width="100%" height="152" frameBorder="0" allowfullscreen="" allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" loading="lazy"></iframe>
        </div>
        <?php endif; ?>
        
        <div class="space-y-4 mb-10">
            <?php if (empty($links)): ?>
                <div class="bg-white/20 backdrop-blur-md rounded-2xl p-10 text-center border border-white/30 text-white">
                    <i class="fas fa-link text-5xl mb-4 opacity-50"></i>
                    <p class="text-xl font-medium">Belum ada link yang ditampilkan.</p>
                </div>
            <?php else: ?>
                <?php foreach ($links as $index => $link): ?>
                    <a href="/redirect?id=<?php echo $link['id']; ?>" 
                       target="_blank"
                       class="link-btn block bg-white hover:bg-gray-50 rounded-xl p-4 shadow-lg relative overflow-hidden group border-2 border-transparent hover:border-white/50"
                       style="animation-delay: <?php echo ($index * 0.1); ?>s;">
                        
                        <div class="absolute left-0 top-0 bottom-0 w-1.5 transition-all group-hover:w-3" style="background: <?php echo htmlspecialchars($themeColor); ?>"></div>
                        
                        <div class="flex items-center justify-between pl-4">
                            <div class="flex items-center flex-1 min-w-0">
                                <?php if ($link['icon']): ?>
                                <div class="w-10 h-10 rounded-full bg-gray-50 flex items-center justify-center mr-4 flex-shrink-0">
                                    <i class="<?php echo htmlspecialchars($link['icon']); ?> text-xl" style="color: <?php echo htmlspecialchars($themeColor); ?>;"></i>
                                </div>
                                <?php endif; ?>
                                
                                <div class="flex-1 min-w-0 pr-4">
                                    <h3 class="font-bold text-gray-800 text-lg group-hover:text-indigo-600 transition truncate">
                                        <?php echo htmlspecialchars($link['title']); ?>
                                        <?php if ($link['is_pinned']): ?>
                                        <i class="fas fa-thumbtack text-yellow-500 text-sm ml-1" title="Pinned"></i>
                                        <?php endif; ?>
                                        <?php if ($link['is_private']): ?>
                                        <i class="fas fa-lock text-gray-400 text-sm ml-1" title="Private"></i>
                                        <?php endif; ?>
                                    </h3>
                                    <?php if ($link['description']): ?>
                                    <p class="text-sm text-gray-500 mt-0.5 truncate"><?php echo htmlspecialchars($link['description']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center text-gray-400 group-hover:bg-indigo-100 group-hover:text-indigo-600 transition transform group-hover:rotate-[-45deg]">
                                <i class="fas fa-arrow-right"></i>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="bg-white/90 backdrop-blur-md rounded-2xl p-6 shadow-xl mb-12">
            <h3 class="font-bold text-gray-800 mb-6 flex items-center justify-center text-sm uppercase tracking-wider">
                <span class="w-8 h-px bg-gray-300 mr-3"></span>
                <i class="fas fa-gamepad mr-2 text-indigo-600"></i> Fun Zone
                <span class="w-8 h-px bg-gray-300 ml-3"></span>
            </h3>
            <div class="grid grid-cols-3 gap-3">
                <button onclick="playGuessGame()" class="flex flex-col items-center justify-center p-3 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-600 transition group">
                    <i class="fas fa-dice text-2xl mb-2 group-hover:scale-110 transition"></i>
                    <span class="text-xs font-bold">Tebak</span>
                </button>
                <button onclick="playSpinGame()" class="flex flex-col items-center justify-center p-3 rounded-xl bg-purple-50 hover:bg-purple-100 text-purple-600 transition group">
                    <i class="fas fa-sync-alt text-2xl mb-2 group-hover:rotate-180 transition duration-500"></i>
                    <span class="text-xs font-bold">Spin</span>
                </button>
                <button onclick="playTapGame()" class="flex flex-col items-center justify-center p-3 rounded-xl bg-pink-50 hover:bg-pink-100 text-pink-600 transition group">
                    <i class="fas fa-hand-pointer text-2xl mb-2 group-hover:scale-90 transition"></i>
                    <span class="text-xs font-bold">Tap</span>
                </button>
            </div>
        </div>
        
        <div class="text-center pb-8">
            <a href="/" class="inline-flex items-center justify-center px-4 py-2 bg-black/20 backdrop-blur-sm rounded-full text-white/80 text-sm font-medium hover:bg-black/30 transition">
                <i class="fas fa-bolt mr-2 text-yellow-400"></i>
                Powered by <?php echo defined('SITE_NAME') ? SITE_NAME : 'BioLink'; ?>
            </a>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function playGuessGame() {
            const number = Math.floor(Math.random() * 10) + 1;
            Swal.fire({
                title: '🎮 Tebak Angka (1-10)',
                text: 'Saya memikirkan sebuah angka...',
                input: 'number',
                inputAttributes: { min: 1, max: 10 },
                confirmButtonText: 'Coba Tebak',
                confirmButtonColor: '#4f46e5',
                showCancelButton: true
            }).then((result) => {
                if (result.isConfirmed) {
                    if (parseInt(result.value) === number) {
                        Swal.fire('🎉 Benar!', `Angkanya adalah ${number}! Kamu hebat!`, 'success');
                    } else {
                        Swal.fire('❌ Salah!', `Angka yang benar adalah ${number}. Coba lagi!`, 'error');
                    }
                }
            });
        }
        
        function playSpinGame() {
            const quotes = [
                "Keberuntungan berpihak pada yang berani! 🦁",
                "Hari ini adalah hari keberuntunganmu! 🍀",
                "Mimpi besar dimulai dari langkah kecil. 👣",
                "Tetaplah bersinar seperti bintang! ✨",
                "Kesuksesan adalah perjalanan, bukan tujuan. 🚀"
            ];
            const quote = quotes[Math.floor(Math.random() * quotes.length)];
            
            let timerInterval;
            Swal.fire({
                title: '🎰 Spinning...',
                html: 'Tunggu sebentar...',
                timer: 1500,
                timerProgressBar: true,
                didOpen: () => { Swal.showLoading(); },
                willClose: () => { clearInterval(timerInterval); }
            }).then((result) => {
                if (result.dismiss === Swal.DismissReason.timer) {
                    Swal.fire({
                        title: '✨ Quote Hoki Kamu',
                        text: quote,
                        icon: 'info',
                        confirmButtonColor: '#9333ea'
                    });
                }
            });
        }
        
        function playTapGame() {
            let taps = 0;
            let timer = 5;
            
            Swal.fire({
                title: '⚡ Tap Challenge',
                text: 'Tap tombol sebanyak mungkin dalam 5 detik!',
                icon: 'question',
                confirmButtonText: 'Mulai!',
                confirmButtonColor: '#db2777'
            }).then((result) => {
                if(result.isConfirmed) {
                    let interval = setInterval(() => {
                        timer--;
                        if(timer <= 0) clearInterval(interval);
                    }, 1000);
                    
                    Swal.fire({
                        title: '🔥 TAP SEKARANG!',
                        html: `<h1 id="tapScore" style="font-size: 4rem; font-weight: bold; margin: 10px 0;">0</h1>
                               <button id="tapBtn" style="background: #db2777; color: white; border: none; padding: 15px 40px; border-radius: 50px; font-size: 1.5rem; font-weight: bold; cursor: pointer; transform: scale(1); transition: transform 0.1s;">TEKAN SAYA!</button>
                               <p style="margin-top:10px">Sisa waktu: <span id="tapTimer">5</span>s</p>`,
                        showConfirmButton: false,
                        didOpen: () => {
                            const scoreEl = document.getElementById('tapScore');
                            const timerEl = document.getElementById('tapTimer');
                            const btn = document.getElementById('tapBtn');
                            
                            btn.addEventListener('click', () => {
                                taps++;
                                scoreEl.innerText = taps;
                                btn.style.transform = 'scale(0.95)';
                                setTimeout(() => btn.style.transform = 'scale(1)', 50);
                            });
                            
                            let gameTimer = setInterval(() => {
                                timer--;
                                timerEl.innerText = timer;
                                if(timer <= 0) {
                                    clearInterval(gameTimer);
                                    Swal.fire({
                                        title: '⏰ Waktu Habis!',
                                        text: `Skor Akhir Kamu: ${taps} Tap!`,
                                        icon: taps > 20 ? 'success' : 'info',
                                        confirmButtonText: 'Main Lagi'
                                    });
                                }
                            }, 1000);
                        }
                    });
                }
            });
        }
    </script>
</body>
</html>