<?php
include 'db.php';

// Fetch all posts securely
$stmt = $conn->prepare("SELECT id, title, image, content, created_at FROM posts ORDER BY created_at DESC");
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Blog</title>
    <style>
        body {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #1f2937;
        }

        /* 4 Posts Per Row Grid */
        .posts-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
            margin-top: 30px;
        }

        .post-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .post-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        .post-card img {
            width: 100%;
            height: 160px;
            object-fit: cover;
        }

        .post-card-body {
            padding: 16px;
        }

        .post-card h2 {
            font-size: 1.1rem;
            margin: 0 0 10px 0;
        }

        .post-card h2 a {
            color: #2563eb;
            text-decoration: none;
        }

        .post-card p {
            font-size: 0.9rem;
            color: #4b5563;
            margin: 0 0 15px 0;
            display: -webkit-box;
            -webkit-line-clamp: 3; /* Limits text to 3 lines */
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .read-more {
            font-size: 0.85rem;
            font-weight: bold;
            color: #2563eb;
            text-decoration: none;
        }

        /* Responsive Breakpoints */
        @media (max-width: 1024px) {
            .posts-grid { grid-template-columns: repeat(3, 1fr); }
        }
        @media (max-width: 768px) {
            .posts-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 480px) {
            .posts-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <h1>Latest Posts</h1>

    <div class="posts-grid">
        <?php while ($row = $result->fetch_assoc()): ?>
            <article class="post-card">
                <?php if (!empty($row['image'])): ?>
                    <img src="<?php echo htmlspecialchars($row['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="Post Thumbnail">
                <?php endif; ?>
                
                <div class="post-card-body">
                    <h2>
                        <a href="view_post.php?id=<?php echo (int)$row['id']; ?>">
                            <?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    </h2>
                    <p><?php echo htmlspecialchars(substr(strip_tags($row['content']), 0, 100)) . '...'; ?></p>
                    <a class="read-more" href="view_post.php?id=<?php echo (int)$row['id']; ?>">Read More →</a>
                </div>
            </article>
        <?php endwhile; ?>
    </div>

</body>
</html>