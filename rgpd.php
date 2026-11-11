<?php

require_once 'include.php';
require_once 'modeles/newsletter.class.php';

echo $twig->render('rgpd.html.twig', [
    'version' => Newsletter::VERSION_POLITIQUE,
]);
