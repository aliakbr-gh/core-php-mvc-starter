<?php

class Controller
{
    protected function view(string $view, array $data = []): void
    {
        view($view, $data);
    }
}
