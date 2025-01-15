<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;

use App\Mail\MailRegisterOTP;
class MailController extends Controller
{


    /**
     * @return void
     */
    public function mailingOTP(){

        //var_dump('hello');
        $url_image = Config::get('app.image_path');


        $mailData = [
            'title' => 'Mail from IT Support ITLegal',
            'body' => 'This is for testing email using smtp.',
            'image_path' => $url_image,
        ];

        Mail::to('lesybar88@gmail.com')->send(new MailRegisterOTP($mailData));

        dd("Email is sent successfully.");

        //return '0';

    }
}
