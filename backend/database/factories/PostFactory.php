<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PostFactory extends Factory
{
    protected $model = Post::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        $topics = [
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

        $topic = array_rand($topics);
        $content = $topics[$topic][array_rand($topics[$topic])];

        // Authenticity score logic:
        // Randomized between 0.4 and 1.0
        // Higher scores for text-only posts
        // Lower scores for image-heavy posts (represented by whether we assign a nullable image url)
        $hasImage = fake()->boolean(40); // 40% chance of having an image
        $imageUrl = $hasImage 
            ? 'https://picsum.photos/seed/' . fake()->word() . '/600/400' 
            : null;

        $authenticityScore = $hasImage 
            ? fake()->randomFloat(4, 0.4, 0.75) // Lower score for image-heavy posts
            : fake()->randomFloat(4, 0.75, 1.0);  // Higher score for text-only posts

        // Recency spread over 60 days, skewed towards last 7 days
        // We use cubic curve to skew dates: x^3 where x is random float between 0 and 1
        $x = fake()->randomFloat(4, 0, 1);
        $daysAgo = $x * $x * $x * 60;
        $createdAt = now()->subSeconds(intval($daysAgo * 24 * 3600));

        return [
            'user_id' => User::factory(),
            'content' => $content,
            'image_url' => $imageUrl,
            'authenticity_score' => $authenticityScore,
            'embedding' => null, // populated by the DatabaseSeeder calling FastAPI
            'created_at' => $createdAt,
            'updated_at' => $createdAt
        ];
    }
}
