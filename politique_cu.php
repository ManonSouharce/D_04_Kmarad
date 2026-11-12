<?php

require_once 'include.php';
require_once 'modeles/newsletter.class.php';

echo $twig->render('politique_cu.html.twig', [
    'version' => Newsletter::VERSION_POLITIQUE,
]);
