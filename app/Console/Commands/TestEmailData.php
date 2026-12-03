<?php

namespace App\Console\Commands;

use App\Models\Email;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('test:email-data')]
#[Description('Test email data with relations')]
class TestEmailData extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing Email Data with Relations...');
        $this->newLine();

        $emails = Email::with(['country', 'keyword'])->take(3)->get();

        foreach ($emails as $email) {
            $this->line('Email: '.$email->email);
            $this->line('Title: '.($email->title ?? 'NULL'));
            $this->line('Author: '.($email->author ?? 'NULL'));
            $this->line('Country: '.($email->country ? $email->country->name : 'NULL'));
            $this->line('Keyword: '.($email->keyword ? $email->keyword->name : 'NULL'));
            $this->newLine();
        }

        $this->info('Testing JSON response format...');
        $jsonData = Email::with(['country', 'keyword'])->first();
        $this->line(json_encode($jsonData, JSON_PRETTY_PRINT));

        return 0;
    }
}
