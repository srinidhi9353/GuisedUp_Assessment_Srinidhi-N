<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Post;
use App\Models\Interaction;
use App\Services\FeedRankingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->command->info("=== Starting Guised Up Seeding Engine ===");

        // 1. Clean up only posts and interactions (preserve real user accounts!)
        $this->command->warn("Clearing posts and interactions (preserving user accounts)...");
        DB::statement('TRUNCATE TABLE interactions RESTART IDENTITY CASCADE;');
        DB::statement('TRUNCATE TABLE posts RESTART IDENTITY CASCADE;');
        DB::statement('DELETE FROM personal_access_tokens;');

        // 2. Upsert the two primary test users (won't overwrite existing accounts)
        $this->command->info("Ensuring test users exist...");
        $user1 = User::updateOrCreate(
            ['email' => 'user1@test.com'],
            [
                'name' => 'User One',
                'password' => Hash::make('password'),
            ]
        );

        $user2 = User::updateOrCreate(
            ['email' => 'user2@test.com'],
            [
                'name' => 'User Two',
                'password' => Hash::make('password'),
            ]
        );

        // 3. Load existing users; create more factory users until we have at least 50
        $existingCount = User::count();
        $needed = max(0, 50 - $existingCount);
        if ($needed > 0) {
            $this->command->info("Creating {$needed} additional users (total will be " . ($existingCount + $needed) . ")...");
            User::factory()->count($needed)->create();
        }

        $allUsers = User::all();
        $this->command->info("Total users available for seeding: " . $allUsers->count());

        // 3. Define User Activity Groups
        // High Active (10% = 5 users)
        // Moderate Active (30% = 15 users)
        // Low Active (60% = 30 users)
        $shuffledUsers = $allUsers->shuffle();
        $highActiveUsers = $shuffledUsers->slice(0, 5)->values();
        $moderateActiveUsers = $shuffledUsers->slice(5, 15)->values();
        $lowActiveUsers = $shuffledUsers->slice(20, 30)->values();

        // Assign close connection groups (friends) to generate strong relationship clusters.
        // Each user has 3-5 users they frequently interact with.
        $userFriends = [];
        foreach ($allUsers as $user) {
            $userFriends[$user->id] = $allUsers
                ->filter(fn($u) => $u->id !== $user->id)
                ->random(rand(3, 5))
                ->pluck('id')
                ->toArray();
        }

        // 4. Create 500 Posts (50 posts for each of the 10 categories)
        $this->command->info("Creating 500 posts across 10 categories...");
        
        $topicsPool = [
            'Travel' => [
                'I got lost in the streets of Rome looking for gelato and ended up in a cooking class with a local nonna. Best mistake ever! Truly a funny travel story.',
                'My luggage went to Madrid while I arrived in Berlin. Traveling light is no longer a suggestion, it is a survival skill. Funny how things work out.',
                'Tried to ask for directions in fluent Japanese, but instead accidentally told the ticket officer that I was a delicious train. He just bowed politely.',
                'A monkey stole my sunglasses in Bali and then tried to barter them back to me for a piece of banana. Truly the most chaotic travel story.',
                'Accidentally booked a hostel in a tiny village instead of the major city. Ended up helping the owner harvest olives all weekend. Best travel detour!',
                'I tried to order a spicy noodle soup in Bangkok and the chef looked at me, laughed, and said \'No, tourist spicy only.\' He was 100% correct.',
                'Currently sitting in a small café in Kyoto. The bamboo forest in Arashiyama is magical at sunrise, but the local deer stole my map.',
                'Exploring the gorgeous beaches of Amalfi Coast. Highly recommend renting a scooter to travel around, even if you almost drive into a vegetable stand.',
                'Backpacking through Patagonia is tough but the views of Fitz Roy make every single mile worth it, even after losing my tent poles.',
                'Discovered a hidden café in Paris overlooking the Seine. Sometimes getting lost is the best travel itinerary.',
                'Had the most incredible street food in Bangkok today. The mango sticky rice is out of this world!',
                'Missed my train in Tokyo and ended up at a local festival in the suburbs. Best travel experience of the year!',
                'Wandering around the historic streets of Prague. The architecture feels like stepping back in time.',
                'Camping in the Icelandic wilderness under the Northern Lights was a surreal experience, though my shoes froze solid overnight.',
                'Tried to navigate the London Underground during rush hour with a giant suitcase. Safe to say I made 200 new close enemies.',
                'Spent three hours trying to find my Airbnb in Lisbon only to realize I was trying to unlock the door of a local police station.',
                'Got chased by a very aggressive goose in a beautiful park in Geneva. Turns out swiss birds do not care about neutrality.',
                'I went to a sauna in Finland and the locals convinced me to jump into a frozen lake. I survived, but I think my soul is still in that ice hole.',
                'Rented a bicycle in Amsterdam and immediately got stuck in a high-speed commuter bike lane. I have never cycled for my life like that before.',
                'Hiked up a volcano in Guatemala to watch it erupt, but a thick cloud rolled in and we only heard loud rumbling noises. Still an epic travel story!'
            ],
            'Fitness' => [
                'Sharing my weekly gym progress updates: finally hit a new personal record on deadlifts. Persistence is everything!',
                'Today was leg day. Walking down the stairs is officially a challenge. Gym progress updates look promising though.',
                'Hit a new personal record of 220 lbs on my bench press today. Consistency and proper form pay off!',
                'Starting a 30-day flexibility challenge. Focus is on hip mobility, hamstring flexibility, and lower back health.',
                'Early morning run completed. 5 miles at a steady 8:30 pace. The fresh air and quiet streets were amazing.',
                'Preparing my meals for the week: grilled chicken, roasted sweet potatoes, and steamed broccoli. Meal prep is key!',
                'Swapped high-intensity workouts for yoga this week. Listening to my body is key to long-term fitness progress.',
                'Hydration, quality sleep, and progressive overload. The three pillars of my fitness journey and gym progress updates.',
                'Warmed up with some dynamic stretching before a heavy squat session. Keep form clean and protect the knees.',
                'Started swimming laps at the local pool twice a week. Great low-impact cardio work to complement weightlifting.',
                'Gym progress updates: down 5 lbs this month while keeping my strength levels steady. Caloric deficit is working.',
                'Rest days are just as important as training days. Muscle grows when you recover, not when you are lifting.',
                'Switched to a push-pull-legs split this month. The extra recovery time per muscle group has been a total game changer.',
                'Finally managed to do my first strict pull-up! It took months of active hangs and negative pull-ups to get here.',
                'Consistency beats intensity every time. Showing up even on days you do not feel like it builds the habit.',
                'Tracking my macronutrients changed everything. Turns out I was not eating nearly enough protein to support recovery.',
                'Gym progress updates: hit 315 lbs on my squat for a double. Form was deep and stable. Celebrating this milestone!',
                'Stretching and foam rolling are tedious, but they make a massive difference in recovery and muscle soreness.',
                'Swapped sports drinks for simple water and electrolyte powder. Feeling much more hydrated during workouts.',
                'Did a 45-minute zone 2 cardio session on the stationary bike. Great for building aerobic base and heart health.'
            ],
            'Technology' => [
                'Quantum computing is advancing much faster than expected. The implications for cryptography are huge.',
                'Testing the new AR glasses today. The hand tracking is surprisingly smooth but battery life is lacking.',
                'Is AI going to replace web developer jobs? Personally, I think it is just a supercharged assistant.',
                'Smart homes are great until your internet goes down and you cannot turn off your living room lights.',
                'Exploring decentralized web protocols. The concept of self-sovereign identity is fascinating.',
                'Hands-on with the new folding screens. The crease is barely noticeable, but the durability remains to be proven.',
                'Wi-Fi 7 is rolling out and the speeds are incredible. Perfect for handling dozens of devices concurrently.',
                'Building a custom home server for media streaming and automated backups. Fun weekend tech project.',
                'Cybersecurity is more critical than ever. Make sure you are using 2FA on all major accounts.',
                'The transition from silicon to chiplets is enabling massive performance jumps in modern CPUs.',
                'Is anyone else experimenting with local LLMs? Running a 7B parameter model on a consumer GPU is surprisingly fast.',
                'We are moving our infrastructure to edge computing. Lower latency for global users, but state management is a pain.',
                'Virtual reality is cool, but augmented reality is where the real daily utility will be.',
                'Cloud computing costs are getting out of hand. Many companies are starting to look at cloud repatriation.',
                'The rise of generative AI has made search engines almost unusable due to the volume of SEO spam.',
                'Been reading about the progress in solid-state batteries. A 10-minute full charge would revolutionize EVs.',
                'Exploring spatial computing design guidelines. Designing interfaces for 3D space is completely different from 2D screens.',
                'The semiconductor supply chain is incredibly fragile. A disruption in one place affects global tech production.',
                'Upgraded my home network with a 10Gbps switch. Overkill? Probably. Fun? Absolutely.',
                'E-ink monitors are becoming popular for writers and programmers. Much easier on the eyes during long sessions.'
            ],
            'Programming' => [
                'Working on a laravel backend development task today. Eloquent scopes and pgvector make database calculations extremely smooth.',
                'React 19 features look extremely clean. The new use() hook and compiler are game changers for frontend state management.',
                'Laravel 12 is out! Love the new helpers and the continued focus on developer experience for modern api creation.',
                'TypeScript is amazing. It catches so many runtime bugs before they even reach production, saving hours of debugging.',
                'Spent 3 hours debugging a typo in my config file. Dev life in a nutshell.',
                'Writing clean code is not about clever tricks; it is about making it easy for the next developer to read.',
                'Exploring functional programming concepts in JavaScript. Currying and pure functions make testing so much easier.',
                'Dockerized my entire local development environment today. No more "it works on my machine" issues!',
                'Learning Rust after years of writing garbage-collected languages. Ownership and borrowing is mind-bending.',
                'Writing comprehensive test suites is the only way to deploy code with confidence on Fridays.',
                'Why does CSS centering still feel like summoning a demon? Flexbox and grid help, but the old fear remains.',
                'Spent the afternoon optimizing database queries. Added indexes and reduced query count from 150 to 3. Huge win!',
                'Currently building a robust REST API. Laravel backend development is so productive with API resources and form requests.',
                'Implementing semantic search using PostgreSQL pgvector. It is amazing how simple vector similarity search has become.',
                'Git rebase can be terrifying when there are conflicts in 15 different files. Remember to take a deep breath.',
                'Building a custom authentication flow with Laravel Sanctum. Backend development is secure and clean.',
                'Clean architecture is great in theory, but sometimes over-engineering a simple CRUD app does more harm than good.',
                'Switching from REST to GraphQL for our new mobile client. The query flexibility is nice, but caching is trickier.',
                'Microservices are cool, but have you tried a well-structured monolith first? Save yourself the network latency.',
                'Automated CI/CD pipelines are a developer\'s best friend. Push to main, run tests, deploy to staging—all hands-free!'
            ],
            'Startups' => [
                'One of the key startup founder lessons I have learned: talk to your customers every single week before you write a single line of code.',
                'Raising a seed round is a full-time job. Happy to share some startup founder lessons we picked up along the way.',
                'Just launched our MVP on Product Hunt today! Exciting and terrifying at the same time. Time to see if anyone actually wants this.',
                'The hardest part of building a startup is not the technology, it is finding product-market fit and retaining users.',
                'Bootstrapping vs VC funding: there is no single right path. It entirely depends on your growth strategy and personal goals.',
                'Had a great feedback session with our early customers. Customer empathy is the ultimate superpower for any founder.',
                'Fail fast, iterate faster. Our first feature did not stick, so we pivoted and saw 2x engagement within two weeks.',
                'Building in public is a powerful marketing tool. Sharing our revenue milestones, tech stack struggles, and founder lessons openly.',
                'Hiring the first five employees is critical. You need builders who thrive in ambiguity and chaos, not just specialists.',
                'Pitching to angel investors tomorrow. Focus is on unit economics, customer acquisition cost, and retention metrics.',
                'A key startup founder lesson: don\'t build a solution looking for a problem. Validate the pain point first.',
                'Our startup just crossed $10k MRR! It took 14 months of grinding, pivoting, and listening to user feedback.',
                'You do not need a massive team to launch a successful startup. Keep it lean, move fast, and automate everything you can.',
                'Equity split among co-founders is a tough conversation, but having it early avoids massive legal headaches down the road.',
                'Marketing for startups is all about finding unscalable channels first before trying to automate growth.',
                'A major founder lesson: fire fast, hire slow. A bad hire in an early-stage startup can destroy team culture instantly.',
                'Focus on cash flow, not just paper valuation. A high valuation won\'t save you if you run out of runway next month.',
                'The startup grind is a marathon, not a sprint. Take care of your mental health, burnouts will sink the company faster than competitors.',
                'Our first landing page had a 1% conversion rate. After copy changes and simplified value props, it is up to 8%.',
                'Startups succeed because of execution, not ideas. A mediocre idea with stellar execution wins every single time.'
            ],
            'Books' => [
                'Here are my top book recommendations for software engineers looking to learn system architecture and clean coding practices.',
                'If you are looking for non-fiction book recommendations, pick up Sapiens by Yuval Noah Harari. Mind-opening history.',
                'Just finished reading Atomic Habits by James Clear. Small 1% changes truly compound over time. Read my review on my blog!',
                'Re-reading Dune before the movie sequel comes out. Herbert\'s world-building and political intrigue remain unmatched.',
                'Reading Quiet by Susan Cain. It completely changed how I view introversion in leadership and collaborative roles.',
                'A library card is the cheapest and most valuable investment you can make for self-education and personal growth.',
                'Just finished Designing Data-Intensive Applications. Highly recommended for system design preparation and developers.',
                'Finished reading Project Hail Mary by Andy Weir. Incredible sci-fi book recommendation that keeps you hooked from page one.',
                'A great book is one that makes you question things you previously took for granted. What are you reading today?',
                'Read Thinking, Fast and Slow. Fascinating breakdown of cognitive biases and decision-making systems. Highly recommended.',
                'Book reviews: finished \'Deep Work\' by Cal Newport. A must-read for anyone trying to build a career in a distracted world.',
                'Just finished \'Man\'s Search for Meaning\' by Viktor Frankl. A powerful reminder of human resilience and finding purpose.',
                'Looking for a gripping thriller book recommendation? Check out \'The Silent Patient\' by Alex Michaelides. Wild twist!',
                'My review of \'Zero to One\' by Peter Thiel: great insights on startup strategy, monopoly power, and building the future.',
                'Finished \'The Lean Startup\' by Eric Ries. Essential reading for founders on build-measure-learn loops and validation.',
                'Looking for fiction recommendations? \'The Midnight Library\' by Matt Haig is a beautiful exploration of regrets and choices.',
                'Book reviews: read \'Shoe Dog\' by Phil Knight. The story of Nike is chaotic, inspiring, and full of startup struggles.',
                'Just finished \'The Phoenix Project\'. A fantastic novel about IT, DevOps, and helping your business succeed. 10/10.',
                'If you want to understand human behavior, my book recommendation is \'Influence\' by Robert Cialdini. Extremely insightful.',
                'Reviewing \'The Subtle Art of Not Giving a F*ck\' by Mark Manson. A refreshingly honest take on self-improvement and values.'
            ],
            'Food' => [
                'Baking sourdough bread at home. The crust turned out perfectly crispy and the crumb is beautiful today!',
                'Tried making an authentic carbonara with guanciale and pecorino romano. Delicious, creamy, and simple.',
                'Exploring local farmers markets. Nothing beats the taste of fresh, organic heirloom tomatoes in summer.',
                'Had an amazing sushi omakase experience last night. The chef explained the origin and aging of every single fish.',
                'Making cold brew coffee at home. Let it steep for 18 hours for a super smooth and low-acid finish.',
                'Flipping homemade pizzas in a wood-fired oven. The leopard spotting on the sourdough crust is beautiful.',
                'Smoked beef brisket for 12 hours. The smoke ring, bark, and tenderness were absolutely perfect.',
                'Discovered a local spice shop with amazing freshly ground cardamom. Time to bake some Swedish cardamom buns!',
                'The secret to a great French onion soup is caramelizing the onions for at least an hour. Patience is delicious.',
                'Tried matcha green tea lattes at three different cafes today. The ceremonial grade matcha makes a huge difference.',
                'Making fresh pasta from scratch tonight. Semolina flour and farm-fresh eggs make the texture so elastic and perfect.',
                'Had some incredible street tacos in Oaxaca. The complexity of the black mole sauce is mind-blowing.',
                'Swapped regular salt for flaky sea salt as a finishing touch. It elevates simple dishes instantly.',
                'Fermenting my own kimchi for the first time. The bubbling action after two days is a sign of good bacteria.',
                'Roasted a whole chicken with garlic, lemon, and rosemary. The skin is incredibly crispy and golden.',
                'Tested a recipe for soft-baked chocolate chip cookies. Adding a touch of espresso powder highlights the chocolate.',
                'Exploring the world of loose-leaf teas. The flavor profile of a high-mountain oolong is so clean and floral.',
                'Tried making shakshuka for brunch today. Poaching the eggs directly in spicy tomato sauce is genius.',
                'Making homemade vanilla extract with vodka and real bourbon vanilla beans. Now we wait three months!',
                'Nothing is more comforting than a hot bowl of traditional ramen with a perfectly jammy soft-boiled egg.'
            ],
            'Personal growth' => [
                'Developing a daily journaling habit to clear mental clutter. Highly recommend it to anyone feeling overwhelmed.',
                'Saying "no" more often has been the best thing I have done for my mental health and focus this year.',
                'Comfort is the enemy of progress. Push yourself to do one uncomfortable thing every single day to grow.',
                'Learning a new skill requires embracing the feeling of being bad at it for a little while.',
                'Success is not about the destination; it is about who you become in the process of achieving it.',
                'Set boundaries, respect your energy, and practice gratitude. Simple habits that yield massive returns over time.',
                'The best investment you can make is in yourself—whether through books, online courses, or physical health.',
                'Mistakes are just feedback. Stop punishing yourself for failure and start learning from it actively.',
                'Make time for daily reflection. Five minutes of quiet thinking can save hours of misguided effort.',
                'The quality of your life is determined by the quality of your daily habits. Build systems, not just goals.',
                'Comparison is the thief of joy. Focus on being better than you were yesterday, not better than someone else.',
                'Accepting responsibility for your actions is the first step toward true personal freedom and empowerment.',
                'Learning to listen actively without preparing your response in your head is a major communication superpower.',
                'Celebrate the small wins. Progress is built on small, consistent steps, not giant leaps.',
                'Surround yourself with people who challenge you to grow, not those who enable your complacency.',
                'Impatience is a sign of weakness. Trust the process, do the work, and let time do its job.',
                'Mindfulness is not about stopping thoughts; it is about observing them without judgment.',
                'The biggest barrier to growth is the belief that you already know everything. Stay curious and teachable.',
                'Write down three things you are grateful for every night. It shifts your focus from lack to abundance.',
                'Forgiving others is not about letting them off the hook; it is about freeing yourself from carrying anger.'
            ],
            'Remote work' => [
                'Transitioned to a fully remote role. My commute is now 10 seconds and my productivity is way up.',
                'Tips for remote work: set clear boundaries between work hours and personal time to prevent burnout.',
                'Upgraded my home office setup with an ergonomic chair and a standing desk. Work from home upgrade complete!',
                'Remote work allows me to work from anywhere, but sometimes I miss the casual watercooler chat and lunch outings.',
                'Focus on output, not hours spent sitting at a desk. The future of work is asynchronous and trust-based.',
                'Creating a dedicated workspace in my house was the best decision for physical and mental separation of work and life.',
                'Asynchronous communication is the secret to successful remote team operations and minimizing meetings.',
                'Taking short walks during lunch breaks is essential to refresh my mind while working remotely all day.',
                'Invest in a good microphone and lighting. Clear communication in video calls makes a huge difference in remote teams.',
                'Working from a local coffee shop today for a change of scenery. The background hum helps my focus.',
                'The best thing about remote work is being able to prep a fresh, hot lunch in my own kitchen every day.',
                'Establishing a morning routine before opening my laptop helps transition my brain into "work mode".',
                'Slack and Teams are great, but sometimes a quick 5-minute call saves 30 minutes of text misunderstanding.',
                'Managing a distributed team requires documenting everything. If it is not written down, it did not happen.',
                'No commute means I get an extra hour of sleep and time to exercise. Remote work has improved my health dramatically.',
                'Remote work is a skill. It takes self-discipline, time management, and proactive communication to master.',
                'Working from an Airbnb in the mountains this week. Digital nomad lifestyle is living up to the hype.',
                'Make sure to shut down your laptop at the end of the day. The temptation to "just check one thing" is a trap.',
                'Our team does a monthly virtual game night to keep social bonds strong despite being scattered across 4 timezones.',
                'A good pair of noise-canceling headphones is a survival necessity when working from home with family around.'
            ],
            'Student life' => [
                'Pulling an all-nighter for my computer science final exam. Coffee and energy drinks are my best friends tonight.',
                'Struggling to balance lectures, part-time work, and a social life. Time management is key.',
                'Just got accepted into the summer internship program! Hard work and dozens of applications finally paid off.',
                'Group projects are either the best experience or a total test of patience. There is rarely any in-between.',
                'Living on ramen, frozen meals, and budget meal preps. College student lifestyle at its finest.',
                'Finally submitted my senior thesis! Months of library research summarized in 50 pages of academic writing.',
                'Navigating university life is as much about learning who you are as it is about academic coursework.',
                'Joined the university robotics club. Building autonomous rovers with a multidisciplinary team is an absolute blast!',
                'The campus library is the best place for deep study, especially the quiet zone on the top floor.',
                'Trying to understand organic chemistry is like trying to read a language written in hexagonal shapes.',
                'Nothing beats the relief of finishing your last final exam and walking out of the hall into summer vacation.',
                'Living in a student dorm teaches you a lot about patience, shared spaces, and how loud people can be at 3 AM.',
                'Taking notes by hand helps me retain information much better than typing them on a laptop during lectures.',
                'Applying for student discounts on every single subscription. Every dollar counts when you are on a budget.',
                'The student union is hosting a free pizza night. You have never seen a room fill up so fast in your life.',
                'Doing a double major is intense, but the crossover between computer science and psychology is fascinating.',
                'Spent the entire day at the campus coffee shop writing my literature review. Café noise is magic.',
                'Participating in my first university hackathon this weekend. 36 hours of coding, sleeping on beanbags, and free food!',
                'Registering for classes is like a high-stakes online auction. One second late and you are stuck with the 8 AM lecture.',
                'Shoutout to the professors who make their lectures engaging instead of just reading walls of text off slide decks.'
            ]
        ];

        $aiServiceUrl = env('AI_SERVICE_URL', 'http://localhost:8001');
        $postsList = [];

        // We want exactly 50 posts per topic (500 posts total)
        $postCount = 0;
        for ($i = 0; $i < 50; $i++) {
            foreach ($topicsPool as $topic => $sentences) {
                // Select base sentence and mutate to guarantee absolute uniqueness
                $baseSentence = $sentences[$i % count($sentences)];
                $sentence = $this->getUniqueContent($topic, $baseSentence, $i);
                
                // Select author randomly
                $author = $allUsers->random();

                // 40% chance of having an image
                $hasImage = (rand(1, 100) <= 40);
                $imageUrl = $hasImage 
                    ? 'https://picsum.photos/seed/' . uniqid() . '/600/400' 
                    : null;

                // Heuristic authenticity score
                $authenticityScore = $hasImage 
                    ? rand(4000, 7500) / 10000.0 // 0.4 to 0.75
                    : rand(7500, 10000) / 10000.0; // 0.75 to 1.0

                // Date spread: skewed towards the last 7 days using quadratic function
                $xVal = rand(0, 10000) / 10000.0;
                $daysAgo = $xVal * $xVal * $xVal * 60; // cubic skew
                $createdAt = now()->subSeconds(intval($daysAgo * 24 * 3600));

                // Call FastAPI for embeddings
                $embeddingVector = null;
                try {
                    $res = Http::timeout(3)->post("{$aiServiceUrl}/embed", ['text' => $sentence]);
                    if ($res->successful()) {
                        $vector = $res->json('embedding');
                        if (is_array($vector) && count($vector) === 384) {
                            $embeddingVector = '[' . implode(',', $vector) . ']';
                        }
                    }
                } catch (\Exception $e) {
                    // Fail silently, fallback to mock embedding below
                }

                // If embedding call failed or service is down, generate a random normalised placeholder embedding
                if (!$embeddingVector) {
                    $mock = array_map(fn() => (rand(-1000, 1000) / 1000.0), range(1, 384));
                    // Normalise vector to unit length
                    $mag = sqrt(array_sum(array_map(fn($val) => $val * $val, $mock)));
                    $mock = array_map(fn($val) => $val / ($mag ?: 1.0), $mock);
                    $embeddingVector = '[' . implode(',', $mock) . ']';
                }

                // Create Post using query builder to avoid duplicate factory events
                $postId = DB::table('posts')->insertGetId([
                    'user_id' => $author->id,
                    'content' => $sentence,
                    'image_url' => $imageUrl,
                    'authenticity_score' => $authenticityScore,
                    'embedding' => DB::raw("'$embeddingVector'::vector"),
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt
                ]);

                $postCount++;
                if ($postCount % 50 === 0) {
                    $this->command->info("Processed {$postCount}/500 posts with embeddings...");
                }
            }
        }

        // Fetch all generated posts for interactions association
        $allPosts = Post::all();

        // 5. Create 5000 Interactions
        $this->command->info("Creating 5000 realistic interactions...");
        
        $interactions = [];
        for ($k = 0; $k < 5000; $k++) {
            // A. Select performer user based on activity levels
            $roll = rand(1, 100);
            if ($roll <= 60) {
                // 60% chance to select a High Active User
                $performer = $highActiveUsers->random();
            } elseif ($roll <= 90) {
                // 30% chance to select a Moderate Active User
                $performer = $moderateActiveUsers->random();
            } else {
                // 10% chance to select a Low Active User
                $performer = $lowActiveUsers->random();
            }

            // B. Select target post (70% friends' posts to build strong relationships, 30% random posts)
            $friends = $userFriends[$performer->id] ?? [];
            $post = null;

            if (count($friends) > 0 && rand(1, 100) <= 70) {
                // Fetch random post written by friends
                $post = $allPosts->filter(fn($p) => in_array($p->user_id, $friends) && $p->user_id !== $performer->id)->random();
            }

            // Fallback if no friends post, or 30% chance
            if (!$post) {
                // Select any post not written by performer
                $eligiblePosts = $allPosts->filter(fn($p) => $p->user_id !== $performer->id);
                $post = $eligiblePosts->isNotEmpty() ? $eligiblePosts->random() : $allPosts->random();
            }

            // C. Interaction type: view (60%), reaction (30%), reply (10%)
            $typeRoll = rand(1, 10);
            $type = 'view';
            if ($typeRoll > 6 && $typeRoll <= 9) {
                $type = 'reaction';
            } elseif ($typeRoll > 9) {
                $type = 'reply';
            }

            // D. Interaction timestamp: must occur after post creation
            $postTime = $post->created_at;
            $secondsDiff = now()->diffInSeconds($postTime);
            $interactSeconds = rand(0, max(0, $secondsDiff));
            $interactTime = $postTime->copy()->addSeconds($interactSeconds);

            $interactions[] = [
                'user_id' => $performer->id,
                'post_id' => $post->id,
                'type' => $type,
                'created_at' => $interactTime
            ];

            if (count($interactions) >= 1000) {
                DB::table('interactions')->insert($interactions);
                $interactions = [];
            }
        }

        // Insert remaining interactions
        if (count($interactions) > 0) {
            DB::table('interactions')->insert($interactions);
        }

        $this->command->info("Interactions fully seeded!");

        // 6. Print Reports
        $this->printReports();
    }

    /**
     * Compile and print seeding evaluation reports.
     */
    private function printReports(): void
    {
        $this->command->info("\n" . str_repeat("=", 50));
        $this->command->info("           GUISED UP SEED REPORT");
        $this->command->info(str_repeat("=", 50));

        $totalUsers = User::count();
        $totalPosts = Post::count();
        $totalInteractions = Interaction::count();

        $this->command->line("Total Users:        {$totalUsers}");
        $this->command->line("Total Posts:        {$totalPosts}");
        $this->command->line("Total Interactions: {$totalInteractions}");
        $this->command->info(str_repeat("-", 50));

        // Top 5 Active Users (posts + interactions)
        $this->command->info("Top 5 Active Users (Posts + Interactions):");
        $topUsers = DB::table('users')
            ->select('users.id', 'users.name', 'users.email', DB::raw('(COALESCE(p.cnt, 0) + COALESCE(i.cnt, 0)) as activity_score'))
            ->leftJoinSub(
                DB::table('posts')->select('user_id', DB::raw('count(*) as cnt'))->groupBy('user_id'),
                'p', 'users.id', '=', 'p.user_id'
            )
            ->leftJoinSub(
                DB::table('interactions')->select('user_id', DB::raw('count(*) as cnt'))->groupBy('user_id'),
                'i', 'users.id', '=', 'i.user_id'
            )
            ->orderByDesc('activity_score')
            ->limit(5)
            ->get();

        foreach ($topUsers as $index => $u) {
            $num = $index + 1;
            $this->command->line(" {$num}. ID: {$u->id} | Name: {$u->name} | Email: {$u->email} | Score: {$u->activity_score}");
        }
        $this->command->info(str_repeat("-", 50));

        // Example Feed Ranking for User 1
        $this->command->info("Executing Ranked Feed Demonstration for User 1 (user1@test.com)...");
        $feedService = new FeedRankingService();
        $rankedFeed = $feedService->getRankedFeed(1, 5); // Fetch top 5 ranked feed items
        $feedItems = $rankedFeed->items();

        if (count($feedItems) > 0) {
            foreach ($feedItems as $index => $post) {
                $num = $index + 1;
                $contentSnippet = substr($post->content, 0, 60) . (strlen($post->content) > 60 ? '...' : '');
                $this->command->line(" [Feed #{$num}] Author: {$post->author_name} | Real: " . round($post->authenticity_score * 100) . "%");
                $this->command->line("   Content: \"{$contentSnippet}\"");
                $this->command->line("   Scores: Rank=" . round($post->ranking_score, 3) . " | Depth=" . round($post->relationship_depth, 3) . " | Similarity=" . round($post->semantic_similarity, 3) . " | Recency=" . round($post->recency_score, 3));
            }
        } else {
            $this->command->warn("   No feed items ranked.");
        }
        $this->command->info(str_repeat("-", 50));

        // Example Semantic Search Demonstration
        $this->command->info("Executing Semantic Search Demonstration...");
        
        $queries = [
            'funny travel stories',
            'laravel backend development'
        ];

        foreach ($queries as $q) {
            $this->command->info(" Query: \"{$q}\"");
            
            // Generate embedding for search
            $aiServiceUrl = env('AI_SERVICE_URL', 'http://localhost:8001');
            $vectorString = null;
            try {
                $res = Http::post("{$aiServiceUrl}/embed", ['text' => $q]);
                if ($res->successful()) {
                    $vector = $res->json('embedding');
                    if (is_array($vector)) {
                        $vectorString = '[' . implode(',', $vector) . ']';
                    }
                }
            } catch (\Exception $e) {
                // fall back to mock
            }

            if ($vectorString) {
                $matches = DB::table('posts')
                    ->join('users', 'posts.user_id', '=', 'users.id')
                    ->selectRaw('posts.id, posts.content, users.name as author_name, (1.0 - (posts.embedding <=> ?)) as similarity', [$vectorString])
                    ->orderByDesc('similarity')
                    ->limit(2)
                    ->get();

                foreach ($matches as $match) {
                    $similarityPercent = round($match->similarity * 100, 2) . '%';
                    $contentSnippet = substr($match->content, 0, 70) . (strlen($match->content) > 70 ? '...' : '');
                    $this->command->line("   - [{$similarityPercent} Match] \"{$contentSnippet}\" (by {$match->author_name})");
                }
            } else {
                $this->command->warn("   Unable to perform semantic search, FastAPI service not responding.");
            }
        }
        $this->command->info(str_repeat("=", 50) . "\n");
    }

    /**
     * Generate unique prefix/suffix combinations to guarantee all 500 seeded posts have completely unique content.
     */
    private function getUniqueContent(string $topic, string $baseSentence, int $index): string
    {
        $prefixes = [
            'Travel' => ['', 'Wow! ', 'Unbelievable. ', 'Honestly, ', 'Throwback: ', 'Quick story: ', 'You won\'t believe this, but ', 'So this happened: ', 'Just remembered when '],
            'Fitness' => ['', 'Update: ', 'Quick update: ', 'Consistency check: ', 'Progress check: ', 'Focusing on: ', 'Daily grind: ', 'So close to goals: '],
            'Technology' => ['', 'Tech thoughts: ', 'Interesting trend: ', 'Been reading about: ', 'Thoughts on: ', 'Latest test: ', 'Just read that '],
            'Programming' => ['', 'Dev log: ', 'Coding thoughts: ', 'Spent some time on: ', 'Quick tip: ', 'Today\'s lesson: ', 'Just shipped: ', 'Fixing a bug: '],
            'Startups' => ['', 'Founder thoughts: ', 'Startup tip: ', 'Hard truth: ', 'Milestone: ', 'Reflections: ', 'Lessons learned: ', 'Building in public: '],
            'Books' => ['', 'Book thoughts: ', 'Quick review: ', 'Reading list: ', 'Highly recommend: ', 'Next up on my shelf: ', 'My review: '],
            'Food' => ['', 'Kitchen update: ', 'Made this today: ', 'Quick recipe: ', 'Cooking experiment: ', 'Tasting notes: ', 'Delicious: '],
            'Personal growth' => ['', 'Daily reflection: ', 'Mindset shift: ', 'Growth tip: ', 'Reminder: ', 'Today\'s takeaway: ', 'Habit check: '],
            'Remote work' => ['', 'WFH life: ', 'Remote update: ', 'Workspace thoughts: ', 'Quick tip for remote: ', 'Async note: ', 'Working from home: '],
            'Student life' => ['', 'Student update: ', 'Study log: ', 'College life: ', 'Late night log: ', 'Quick tip: ', 'Campus notes: ']
        ];

        $suffixes = [
            'Travel' => ['', ' #travel', ' #adventure', ' What an adventure.', ' Still can\'t believe it.', ' Absolute chaos.', ' Good times.', ' Unforgettable.'],
            'Fitness' => ['', ' #fitness', ' #gym', ' Consistency is key.', ' No excuses.', ' Keep pushing.', ' Feeling great.'],
            'Technology' => ['', ' #tech', ' #innovation', ' The future is here.', ' What do you think?', ' Exciting times.'],
            'Programming' => ['', ' #coding', ' #dev', ' Clean code always.', ' Time for coffee.', ' Happy coding!', ' Backend issues.'],
            'Startups' => ['', ' #startup', ' #founder', ' Keep grinding.', ' Validate early.', ' Onwards and upwards.'],
            'Books' => ['', ' #reading', ' #books', ' Read more books.', ' 10/10.', ' Highly recommended.', ' What are your thoughts?'],
            'Food' => ['', ' #foodie', ' #homemade', ' So delicious!', ' Bon appétit!', ' Chef mode on.', ' Highly recommend trying this.'],
            'Personal growth' => ['', ' #growth', ' #mindset', ' Keep learning.', ' Stay curious.', ' Day by day.', ' Grateful.'],
            'Remote work' => ['', ' #remotework', ' #wfh', ' Async is the way.', ' Work from anywhere.', ' Productivity check.'],
            'Student life' => ['', ' #student', ' #college', ' Time to study.', ' Back to books.', ' Exhausted but happy.']
        ];

        $prefix = isset($prefixes[$topic]) ? $prefixes[$topic][$index % count($prefixes[$topic])] : '';
        $suffix = isset($suffixes[$topic]) ? $suffixes[$topic][$index % count($suffixes[$topic])] : '';

        return $prefix . $baseSentence . $suffix;
    }
}
