<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo accounts so reviewers can test sharing between users.
     * Password for all: "password" (demo only — documented in README).
     */
    public function run(): void
    {
        $users = collect([
            ['name' => 'Alice Owner', 'email' => 'alice@demo.test'],
            ['name' => 'Bob Reviewer', 'email' => 'bob@demo.test'],
            ['name' => 'Carol Guest', 'email' => 'carol@demo.test'],
        ])->map(fn ($u) => User::updateOrCreate(
            ['email' => $u['email']],
            ['name' => $u['name'], 'password' => 'password']
        ));

        $alice = $users[0];
        $bob = $users[1];

        if ($alice->ownedDocuments()->doesntExist()) {
            $welcome = $alice->ownedDocuments()->create([
                'title' => 'Welcome — shared with Bob',
                'content' => '<h1>Team notes</h1><p>This document is <strong>owned by Alice</strong> and <em>shared with Bob</em>.</p>'
                    .'<ol><li data-list="bullet">Log in as Bob to see it under <u>Shared with me</u></li>'
                    .'<li data-list="bullet">Carol cannot open it (403)</li></ol>',
            ]);
            $welcome->collaborators()->attach($bob->id);

            $alice->ownedDocuments()->create([
                'title' => 'Alice private draft',
                'content' => '<p>Only Alice can see this one.</p>',
            ]);
        }
    }
}
