<?php
    session_start();
    $_SESSION=[];//on vide la session
    session_destroy(); //on detruit la session
    header("location:index.php");//on renvoie a la page connexion
    exit;
?>