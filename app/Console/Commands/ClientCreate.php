<?php

namespace App\Console\Commands;

use App\Models\Client;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('client:create {name : The client display name} {slug : The subdomain slug}')]
#[Description('Create a new multi-tenant client')]
class ClientCreate extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $name = $this->argument('name');
        $slug = $this->argument('slug');

        $client = Client::create([
            'name' => $name,
            'slug' => $slug,
        ]);

        $this->components->info("Client [{$client->name}] created with slug [{$client->slug}].");
        $this->components->twoColumnDetail('Available at', "<fg=blue>https://{$slug}.laravelreact.test</>");
    }
}
