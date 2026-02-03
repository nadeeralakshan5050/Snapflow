<?php
require_once 'config.php';
require_once 'functions.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user_id = getCurrentUser();
$user = getUserInfo($user_id);

// Get posts for feed
$sql = "SELECT p.*, u.username, u.profile_pic, 
        (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
        (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
        EXISTS(SELECT 1 FROM likes WHERE post_id = p.id AND user_id = ?) as is_liked
        FROM posts p 
        JOIN users u ON p.user_id = u.id 
        WHERE p.privacy = 'public' OR p.user_id = ?
        ORDER BY p.created_at DESC 
        LIMIT 20";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$posts = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SnapFlow - Home</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Splash Screen -->
    <div id="splash-screen">
        <div class="splash-content">
            <div class="logo-fullscreen">
                <h1>SnapFlow</h1>
            </div>
            <div class="loading-text">
                <p>Powered by SnapFlow <?php echo APP_YEAR; ?></p>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="container" id="main-container">
        <!-- Navigation Bar -->
        <nav class="navbar">
            <div class="nav-left">
                <button class="menu-btn" id="menu-btn">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="logo">
                    <img src="assets/logo.png" alt="SnapFlow Logo">
                    <h2>SnapFlow</h2>
                </div>
            </div>
            
            <div class="nav-center">
                <div class="search-container">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" class="search-box" id="search-box" placeholder="Search videos, photos, people...">
                    <div class="search-results" id="search-results"></div>
                </div>
            </div>
            
            <div class="nav-right">
                <button class="btn btn-primary" id="signin-btn">
                    <i class="fas fa-user"></i> Profile
                </button>
            </div>
        </nav>

        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3>Menu</h3>
                <button class="close-sidebar" id="close-sidebar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <ul class="sidebar-menu">
                <li><a href="index.php"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="trending.php"><i class="fas fa-fire"></i> Trending</a></li>
                <li><a href="following.php"><i class="fas fa-user-friends"></i> Following</a></li>
                <li><a href="about.php"><i class="fas fa-info-circle"></i> About Us</a></li>
                <li><a href="privacy.php"><i class="fas fa-shield-alt"></i> Privacy Policy</a></li>
                <li><a href="terms.php"><i class="fas fa-file-contract"></i> Terms of Service</a></li>
                <li><a href="guidelines.php"><i class="fas fa-book"></i> Community Guidelines</a></li>
                <li><a href="help.php"><i class="fas fa-question-circle"></i> Help Center</a></li>
                <li><a href="safety.php"><i class="fas fa-safety-first"></i> Safety Center</a></li>
            </ul>
        </div>

        <!-- Profile Sidebar (Right) -->
        <div class="profile-sidebar" id="profile-sidebar">
            <div class="profile-header">
                <div class="profile-info">
                    <img src="uploads/<?php echo $user['profile_pic']; ?>" alt="Profile Picture">
                    <h4><?php echo $user['username']; ?></h4>
                </div>
                <button class="close-profile" id="close-profile">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <ul class="profile-menu">
                <li><a href="profile.php"><i class="fas fa-user-circle"></i> My Profile</a></li>
                <li><a href="create_account.php"><i class="fas fa-plus-circle"></i> Create New Account</a></li>
                <li><a href="switch_account.php"><i class="fas fa-exchange-alt"></i> Switch Account</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <main class="main-content">
            <div class="feed">
                <?php while($post = $posts->fetch_assoc()): ?>
                <div class="post-card">
                    <div class="post-header">
                        <img src="uploads/<?php echo $post['profile_pic']; ?>" alt="Profile">
                        <div class="post-user-info">
                            <h4><?php echo $post['username']; ?></h4>
                            <span class="post-time"><?php echo timeAgo($post['created_at']); ?></span>
                        </div>
                        <button class="follow-btn" data-user="<?php echo $post['user_id']; ?>">
                            Follow
                        </button>
                    </div>
                    
                    <?php if($post['title']): ?>
                    <h3 class="post-title"><?php echo $post['title']; ?></h3>
                    <?php endif; ?>
                    
                    <?php if($post['media_type'] == 'video'): ?>
                    <div class="post-media video-container">
                        <video controls>
                            <source src="uploads/<?php echo $post['media_file']; ?>" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                    </div>
                    <?php elseif($post['media_type'] == 'image'): ?>
                    <div class="post-media">
                        <img src="uploads/<?php echo $post['media_file']; ?>" alt="Post Image">
                    </div>
                    <?php endif; ?>
                    
                    <div class="post-stats">
                        <span class="views"><i class="fas fa-eye"></i> <?php echo $post['views']; ?> views</span>
                        <span class="likes"><i class="fas fa-heart"></i> <?php echo $post['like_count']; ?></span>
                        <span class="comments"><i class="fas fa-comment"></i> <?php echo $post['comment_count']; ?></span>
                    </div>
                    
                    <div class="post-actions">
                        <button class="like-btn <?php echo $post['is_liked'] ? 'liked' : ''; ?>" data-post="<?php echo $post['id']; ?>">
                            <i class="fas fa-heart"></i> Like
                        </button>
                        <button class="comment-btn" data-post="<?php echo $post['id']; ?>">
                            <i class="fas fa-comment"></i> Comment
                        </button>
                        <button class="share-btn">
                            <i class="fas fa-share"></i> Share
                        </button>
                    </div>
                    
                    <div class="comments-section" id="comments-<?php echo $post['id']; ?>">
                        <!-- Comments will be loaded here -->
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </main>

        <!-- Bottom Navigation -->
        <div class="bottom-nav">
            <a href="index.php" class="nav-item active">
                <i class="fas fa-home"></i>
                <span>Home</span>
            </a>
            <a href="videos.php" class="nav-item">
                <i class="fas fa-video"></i>
                <span>Videos</span>
            </a>
            <a href="upload.php" class="nav-item">
                <i class="fas fa-upload"></i>
                <span>Upload</span>
            </a>
            <a href="posts.php" class="nav-item">
                <i class="fas fa-image"></i>
                <span>Posts</span>
            </a>
            <a href="profile.php" class="nav-item">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
        </div>
    </div>

    <!-- Search Overlay -->
    <div class="search-overlay" id="search-overlay">
        <div class="search-modal">
            <input type="text" class="search-input" placeholder="Type to search...">
            <div class="search-suggestions"></div>
        </div>
    </div>

    <script src="js/script.js"></script>
</body>
</html>