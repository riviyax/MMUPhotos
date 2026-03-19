<?php require_once '../core/init.php';
$image=new Image($pdo);

if(isset($_POST['edit'])){
    $image->markEdited($_POST['id']);
    header("Location: editor_dashboard.php");
}
?>