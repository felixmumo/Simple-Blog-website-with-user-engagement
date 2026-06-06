<?php
include 'db.php';

if(isset($_POST['submit'])){

    $title = $_POST['title'];
    $content = $_POST['content'];

    $image = $_FILES['image']['name'];
    $tmp = $_FILES['image']['tmp_name'];

    $path = "uploads/" . time() . "_" . $image;

    move_uploaded_file($tmp, $path);

    $sql = "INSERT INTO posts(title,content,image)
            VALUES('$title','$content','$path')";

    mysqli_query($conn,$sql);

    header("Location:index.php");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Blog Post</title>
</head>
<body>

<h2>Create Blog Post</h2>

<form method="POST" enctype="multipart/form-data">

    <input type="text"
           name="title"
           placeholder="Blog Title"
           required>
    <br><br>

    <textarea name="content"
              rows="6"
              cols="50"
              placeholder="Blog Content"
              required></textarea>
    <br><br>

    <input type="file"
           name="image"
           required>
    <br><br>

    <button name="submit">
        Publish Post
    </button>

</form>

</body>
</html>