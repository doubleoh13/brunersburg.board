<?php

use App\Models\Category;
use App\Models\User;

test('guests are redirected to login', function () {
    $this->get('/board')->assertRedirect('/login');
});

test('a member sees the board with its categories', function () {
    $user = User::factory()->create();
    Category::factory()->create(['name' => 'Harvest Crew']);

    $this->actingAs($user)
        ->get('/board')
        ->assertOk()
        ->assertSee($user->name)
        ->assertSee('Harvest Crew')
        ->assertSee('Boards');
});

test('boards render in position order', function () {
    $user = User::factory()->create();
    Category::factory()->create(['name' => 'Second', 'position' => 2]);
    Category::factory()->create(['name' => 'First', 'position' => 1]);

    $this->actingAs($user)
        ->get('/board')
        ->assertSeeInOrder(['First', 'Second']);
});
