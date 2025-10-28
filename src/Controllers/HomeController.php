<?php

namespace Martins\TwigTicketly\Controllers;

class HomeController extends BaseController {
    public function index() {
        $this->render('pages/landing.twig');
    }
}