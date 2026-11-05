<?php

namespace Modules\Blog\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('blog:publish-posts')]
#[Description('Publish pending blog posts.')]
class PublishPosts extends Command
{
    /**
     * Execute the console command.
     */
    public function handle() {}
}
