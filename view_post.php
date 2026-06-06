<?php
// ==============================================
// Secure Single Blog Post with Comment System
// Includes: Prepared statements, XSS protection, CSRF, HTML sanitization
// Premium modern UI with responsive design
// ==============================================

// Enable error reporting for development (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session for CSRF token
session_start();

// Include database connection
require_once 'db.php';

// ==============================================
// 1. VALIDATE & SANITIZE POST ID
// ==============================================
$post_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$post_id || $post_id <= 0) {
    die("<div style='text-align:center; padding:50px; font-family:system-ui;'>❌ Invalid post ID. <a href='index.php'>Return to blog</a></div>");
}

// ==============================================
// 2. FETCH POST WITH PREPARED STATEMENT (SQL Injection protection)
// ==============================================
$post_stmt = mysqli_prepare($conn, "SELECT * FROM posts WHERE id = ?");
mysqli_stmt_bind_param($post_stmt, "i", $post_id);
mysqli_stmt_execute($post_stmt);
$post_result = mysqli_stmt_get_result($post_stmt);
$row = mysqli_fetch_assoc($post_result);

if (!$row) {
    die("<div style='text-align:center; padding:50px; font-family:system-ui;'>📖 Post not found. <a href='index.php'>Back to homepage</a></div>");
}

// ==============================================
// 3. HANDLE COMMENT SUBMISSION (with CSRF & validation)
// ==============================================
$comment_error = '';
$comment_success = '';

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_btn'])) {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $comment_error = "❌ Security validation failed. Please refresh the page and try again.";
    } else {
        // Sanitize and validate inputs
        $name = trim($_POST['name'] ?? '');
        $comment = trim($_POST['comment'] ?? '');
        
        $name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $comment = htmlspecialchars($comment, ENT_QUOTES, 'UTF-8');
        
        if (empty($name) || empty($comment)) {
            $comment_error = "❌ Please fill in both name and comment fields.";
        } elseif (strlen($name) > 100) {
            $comment_error = "❌ Name must be less than 100 characters.";
        } elseif (strlen($comment) > 2000) {
            $comment_error = "❌ Comment must be less than 2000 characters.";
        } else {
            // Insert comment using prepared statement
            $insert_stmt = mysqli_prepare($conn, "INSERT INTO comments (post_id, commenter_name, comment, created_at) VALUES (?, ?, ?, NOW())");
            mysqli_stmt_bind_param($insert_stmt, "iss", $post_id, $name, $comment);
            
            if (mysqli_stmt_execute($insert_stmt)) {
                $comment_success = "✅ Comment posted successfully!";
                // Regenerate CSRF token after successful post
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } else {
                $comment_error = "❌ Database error. Please try again later.";
            }
            mysqli_stmt_close($insert_stmt);
        }
    }
}

// ==============================================
// 4. FETCH COMMENTS WITH PREPARED STATEMENT (sorted newest first)
// ==============================================
$comment_stmt = mysqli_prepare($conn, "SELECT * FROM comments WHERE post_id = ? ORDER BY created_at DESC");
mysqli_stmt_bind_param($comment_stmt, "i", $post_id);
mysqli_stmt_execute($comment_stmt);
$comments_result = mysqli_stmt_get_result($comment_stmt);
$comments = mysqli_fetch_all($comments_result, MYSQLI_ASSOC);

// Close statements
mysqli_stmt_close($post_stmt);
mysqli_stmt_close($comment_stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?php echo htmlspecialchars($row['title']); ?> | Premium Blog</title>
    
    <!-- Google Fonts + Premium Font Stack -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome 6 (free icons) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            color: #0f172a;
            line-height: 1.5;
        }

        /* Premium container */
        .blog-container {
            max-width: 880px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }

        /* Card style wrapper */
        .post-card {
            background: #ffffff;
            border-radius: 2rem;
            box-shadow: 0 20px 35px -12px rgba(0,0,0,0.08), 0 1px 2px rgba(0,0,0,0.02);
            overflow: hidden;
            margin-bottom: 2.5rem;
            transition: transform 0.2s ease;
        }

        /* Back button premium */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: white;
            padding: 0.6rem 1.2rem;
            border-radius: 60px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            color: #1e293b;
            margin-bottom: 1.5rem;
            transition: all 0.2s;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #e2e8f0;
        }
        .back-link:hover {
            background: #f8fafc;
            transform: translateX(-4px);
            border-color: #cbd5e1;
            box-shadow: 0 4px 8px rgba(0,0,0,0.05);
        }

        /* Hero image */
        .hero-image {
            width: 100%;
            max-height: 480px;
            object-fit: cover;
            display: block;
            background: #e2e8f0;
        }

        /* Post content area */
        .post-content {
            padding: 2rem 2.2rem 2.2rem;
        }

        .post-title {
            font-size: 2.4rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            line-height: 1.25;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
        }

        .post-meta {
            display: flex;
            gap: 1.2rem;
            font-size: 0.85rem;
            color: #475569;
            border-bottom: 1px solid #eef2ff;
            padding-bottom: 1.2rem;
            margin-bottom: 1.8rem;
        }
        .post-meta i {
            margin-right: 0.4rem;
            color: #3b82f6;
        }

        .post-body {
            font-size: 1.05rem;
            line-height: 1.65;
            color: #1e293b;
        }
        .post-body p {
            margin-bottom: 1.2rem;
        }
        .post-body img {
            max-width: 100%;
            border-radius: 1rem;
            margin: 1.5rem 0;
        }

        /* comments section */
        .comments-section {
            background: white;
            border-radius: 1.5rem;
            padding: 1.8rem 2rem;
            box-shadow: 0 8px 25px -12px rgba(0,0,0,0.06);
            margin-top: 0.5rem;
            border: 1px solid #eef2ff;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }
        .section-title i {
            color: #3b82f6;
            font-size: 1.3rem;
        }

        /* comment form premium */
        .comment-form {
            background: #f9fafb;
            padding: 1.5rem;
            border-radius: 1.2rem;
            margin-bottom: 2rem;
            border: 1px solid #eef2ff;
        }
        .form-group {
            margin-bottom: 1.2rem;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.85rem;
            margin-bottom: 0.5rem;
            color: #334155;
        }
        .form-group input, 
        .form-group textarea {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 1rem;
            font-family: 'Inter', sans-serif;
            font-size: 0.95rem;
            transition: all 0.2s;
            background: white;
        }
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
        }
        .submit-btn {
            background: #0f172a;
            color: white;
            border: none;
            padding: 0.8rem 1.8rem;
            border-radius: 2rem;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
        }
        .submit-btn:hover {
            background: #1e293b;
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(0,0,0,0.1);
        }
        .alert {
            padding: 0.9rem 1.2rem;
            border-radius: 1rem;
            margin-bottom: 1.2rem;
            font-size: 0.9rem;
        }
        .alert-error {
            background: #fee2e2;
            color: #b91c1c;
            border-left: 4px solid #ef4444;
        }
        .alert-success {
            background: #e0f2fe;
            color: #075985;
            border-left: 4px solid #0ea5e9;
        }

        /* comment item premium */
        .comment-item {
            background: #fefefe;
            border: 1px solid #edf2f7;
            border-radius: 1.2rem;
            padding: 1.2rem 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.15s;
        }
        .comment-item:hover {
            background: #fafcff;
            border-color: #cbd5e1;
        }
        .comment-name {
            font-weight: 700;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .comment-name i {
            color: #3b82f6;
            font-size: 0.9rem;
        }
        .comment-date {
            font-size: 0.7rem;
            color: #64748b;
            margin-left: 0.5rem;
            font-weight: normal;
        }
        .comment-text {
            margin-top: 0.6rem;
            color: #334155;
            line-height: 1.5;
        }
        .empty-comments {
            text-align: center;
            padding: 2rem;
            color: #64748b;
            background: #f9fafb;
            border-radius: 1.2rem;
        }

        @media (max-width: 640px) {
            .blog-container {
                padding: 0 1rem;
                margin: 1rem auto;
            }
            .post-title {
                font-size: 1.8rem;
            }
            .post-content {
                padding: 1.5rem;
            }
            .comments-section {
                padding: 1.2rem;
            }
        }

        hr {
            margin: 1rem 0;
            border: none;
            border-top: 1px solid #eef2ff;
        }
    </style>
</head>
<body>

<div class="blog-container">
    <!-- Elegant back link -->
    <a href="index.php" class="back-link">
        <i class="fas fa-arrow-left"></i> Back to all articles
    </a>

    <!-- Main Post Card -->
    <article class="post-card">
        <?php if (!empty($row['image'])): ?>
            <img class="hero-image" src="<?php echo htmlspecialchars($row['image']); ?>" alt="<?php echo htmlspecialchars($row['title']); ?>">
        <?php endif; ?>
        
        <div class="post-content">
            <h1 class="post-title"><?php echo htmlspecialchars($row['title']); ?></h1>
            <div class="post-meta">
                <span><i class="far fa-calendar-alt"></i> <?php echo date('F j, Y', strtotime($row['created_at'] ?? 'now')); ?></span>
                <span><i class="far fa-comment-dots"></i> <?php echo count($comments); ?> comments</span>
            </div>
            <div class="post-body">
                <?php echo nl2br(htmlspecialchars($row['content'])); ?>
            </div>
        </div>
    </article>

    <!-- Comments + Form Section -->
    <div class="comments-section">
        <div class="section-title">
            <i class="fas fa-message"></i> 
            <span>Join the conversation</span>
        </div>

        <!-- Display alerts -->
        <?php if ($comment_error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($comment_error); ?></div>
        <?php endif; ?>
        <?php if ($comment_success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($comment_success); ?></div>
        <?php endif; ?>

        <!-- Comment Form with CSRF Protection -->
        <form method="POST" class="comment-form">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            
            <div class="form-group">
                <label for="name"><i class="fas fa-user"></i> Your name</label>
                <input type="text" id="name" name="name" placeholder="e.g., Sarah Chen" required maxlength="100">
            </div>
            
            <div class="form-group">
                <label for="comment"><i class="fas fa-pen"></i> Your comment</label>
                <textarea id="comment" name="comment" rows="4" placeholder="Share your thoughts..." required maxlength="2000"></textarea>
            </div>
            
            <button type="submit" name="comment_btn" class="submit-btn">
                <i class="fas fa-paper-plane"></i> Post comment
            </button>
        </form>

        <hr>

        <div class="section-title" style="margin-top: 0.5rem;">
            <i class="fas fa-comments"></i>
            <span>Reader insights (<?php echo count($comments); ?>)</span>
        </div>

        <?php if (count($comments) > 0): ?>
            <?php foreach ($comments as $c): ?>
                <div class="comment-item">
                    <div class="comment-name">
                        <i class="fas fa-circle-user"></i> 
                        <?php echo htmlspecialchars($c['commenter_name']); ?>
                        <span class="comment-date">
                            • <?php echo date('M j, Y g:i A', strtotime($c['created_at'])); ?>
                        </span>
                    </div>
                    <div class="comment-text">
                        <?php echo nl2br(htmlspecialchars($c['comment'])); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-comments">
                <i class="far fa-comment-dots" style="font-size: 2rem; opacity: 0.5;"></i>
                <p style="margin-top: 0.5rem;">No comments yet. Be the first to share your thoughts!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>

<?php
// Close database connection (optional, PHP will close automatically)
mysqli_close($conn);
?>