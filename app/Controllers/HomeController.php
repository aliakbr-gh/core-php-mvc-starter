<?php

class HomeController extends Controller
{
    public function index(): void
    {
        auth_required();
        $this->view('home/index', ['title' => 'Dashboard']);
    }
}
