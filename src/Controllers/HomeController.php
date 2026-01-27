<?php

namespace Aaditya\Cms\Controllers;

class HomeController extends BaseController
{
    public function index(): void
    {
        $data = [
            'title' => 'Welcome to CMS',
            'heading' => 'Full Stack Development Project',
            'message' => 'Your project is now set up and ready to go!'
        ];

        $this->render('home/index.twig', $data);
    }

    public function about(): void
    {
        $data = [
            'title' => 'About Us',
            'heading' => 'About This Project',
            'content' => 'This is a full-stack development coursework project built with PHP and Twig.'
        ];

        $this->render('home/about.twig', $data);
    }
}
