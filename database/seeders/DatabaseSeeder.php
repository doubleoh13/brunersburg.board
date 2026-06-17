<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Post;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $alex = $this->member('Alex', 'alex@example.com');
        $jordan = $this->member('Jordan', 'jordan@example.com');

        $this->call(CategorySeeder::class);

        if (Thread::query()->exists()) {
            return;
        }

        $projects = Category::query()->where('slug', 'projects')->first();
        $deliveries = Category::query()->where('slug', 'deliveries')->first();

        // Projects — the opening post carries the whole thread, reddit-style.
        $this->seedThread($projects, $alex, 'Wash-stall plumbing rebuild',
            'Starting the wash-stall plumbing this week. Swapping the cracked hot-water line, reseating the floor drain, and putting in new shutoff valves while we\'re in there. Will post progress.',
            ['Drain is reseated and holding. Hot-water line goes in tomorrow.'], $jordan);

        $this->seedThread($projects, $jordan, 'Re-side the loft\'s south wall',
            'The south wall boards are rotted out and need to come off. Want to re-side it but need to price cedar vs. pine first. Anyone have a lead on rough-cut lumber? Trying to get a quote before next week.');

        $this->seedThread($projects, $alex, 'Round-pen gate latch',
            'Self-latch is sprung and the gate swings open on its own. Replacement latch is on order — I\'ll install it once it lands. Prop the gate shut until then.');

        $this->seedThread($projects, $jordan, 'Repaint the tack room',
            'Going to do two coats of the gray with white trim. Need to pull the saddle racks off the wall before we start.',
            ['Tack room is done — racks are back up and everything\'s put away.', 'Looks sharp. Let\'s do the feed room next.'], $alex);

        $this->seedThread($projects, $alex, 'Auger the south paddock post holes',
            'Twelve holes for the new run-in fence line. Planning to rent the towable auger for a Saturday — who\'s around to help?');

        // Deliveries — expected, arrived, and delayed shipments.
        $this->seedThread($deliveries, $jordan, 'Hay delivery — Thursday',
            '2 tons of timothy/orchard mix coming Thursday morning. Stacking in the loft, leaving a row by the stairs for daily feed. Let\'s get the loft cleared so we can stack straight off the truck.',
            ['Loft is cleared and swept, ready to go.'], $alex);

        $this->seedThread($deliveries, $alex, 'Shavings pallet — Tractor Supply pickup',
            'One pallet of pine shavings, 65 bags, ready at the Defiance store. I\'ll grab the flatbed and pick it up this week.');

        $this->seedThread($deliveries, $jordan, 'Grain order — 12 bags',
            'Ten bags of the 12% pellet and two of the senior feed. Goes in the bins by the feed room door.',
            ['Grain came in a day early. All twelve bags are binned and dated.', 'Nice. Senior feed is the two on the right.'], $alex);

        $this->seedThread($deliveries, $alex, 'Fence panels — back-ordered',
            'Six 16ft continuous-fence panels ordered. Supplier says steel is back-ordered about 3 weeks, so don\'t count on these until late month.');

        $this->seedShowcase($alex, $jordan);
    }

    /**
     * Demonstrate the private-audience features: a restricted in-thread post
     * with a quoted reply that inherits its audience, plus a private message.
     */
    private function seedShowcase(User $alex, User $jordan): void
    {
        $thread = Thread::query()->where('slug', 'wash-stall-plumbing-rebuild')->first();

        if ($thread) {
            // A restricted post only Alex and Jordan can see, mid-thread.
            $bonus = $thread->posts()->create([
                'user_id' => $alex->id,
                'body' => 'Jordan — nice work on this one. Grab yourself a $100 bonus out of petty cash.',
                'visibility' => Post::VISIBILITY_RESTRICTED,
            ]);
            $bonus->audience()->sync([$alex->id, $jordan->id]);

            // Jordan quotes it; the reply inherits the same private audience.
            $thanks = $thread->posts()->create([
                'user_id' => $jordan->id,
                'body' => 'Thanks, much appreciated!',
                'visibility' => Post::VISIBILITY_RESTRICTED,
                'quoted_post_id' => $bonus->id,
            ]);
            $thanks->audience()->sync([$alex->id, $jordan->id]);

            $thread->forceFill(['last_posted_at' => now()])->save();
        }

        // A private group conversation off any board.
        $message = Thread::query()->create([
            'user_id' => $alex->id,
            'title' => 'Weekend coverage',
            'slug' => 'dm-weekend-coverage',
            'visibility' => Thread::VISIBILITY_PRIVATE,
            'last_posted_at' => now(),
        ]);
        $message->participants()->sync([$alex->id, $jordan->id]);
        $message->posts()->create([
            'user_id' => $alex->id,
            'body' => 'Can you cover morning feed Saturday? I\'ve got the vet coming early Sunday.',
        ]);
        $message->posts()->create([
            'user_id' => $jordan->id,
            'body' => 'Yep, I\'ve got Saturday. Text me if the vet needs a hand Sunday.',
        ]);
    }

    /**
     * Create (or fetch) a member with the shared demo password.
     */
    private function member(string $name, string $email): User
    {
        return User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => Hash::make('password')],
        );
    }

    /**
     * Create a thread with its opening post and any replies.
     *
     * @param  list<string>  $replies
     */
    private function seedThread(
        Category $board,
        User $author,
        string $title,
        string $opening,
        array $replies = [],
        ?User $replyAuthor = null,
    ): void {
        $thread = Thread::query()->create([
            'category_id' => $board->id,
            'user_id' => $author->id,
            'title' => $title,
            'slug' => str($title)->slug(),
            'last_posted_at' => now(),
        ]);

        $thread->posts()->create(['user_id' => $author->id, 'body' => $opening]);

        foreach ($replies as $reply) {
            $thread->posts()->create(['user_id' => ($replyAuthor ?? $author)->id, 'body' => $reply]);
        }
    }
}
