<?php

namespace App\Support;

final class SeoPages
{
    public static function all(): array
    {
        return [
            'home' => self::page(
                '/',
                'Spa in Langford, BC | Day Spa Services',
                'Relax at a top-rated day spa in Langford, BC. Enjoy massage, facials, manicures, pedicures, and more with experienced therapists. Book your appointment today.',
                'Day Spa in Langford, BC',
                "Spa A’lita is a trusted day spa in Langford, BC, offering full body massage, facials, manicures, pedicures, acupressure foot massage, waxing, and body treatments. Guests can book a relaxing single treatment or a couples spa package with experienced estheticians and therapists. Explore all spa services, browse our spa packages, or book your visit today.",
                [
                    ['title' => 'What Sets Spa A’lita Apart in Langford?', 'paragraphs' => ["With more than 20 years in business, we know that a great spa visit starts with a calm space, a friendly team, and treatments that fit your needs. Spa A’lita is a highly regarded day spa in Langford for guests who want to unwind, refresh their skin, or simply take an hour for themselves."]],
                    ['title' => 'What Spa Services Are Available in Langford?', 'paragraphs' => ["Our spa services cover relaxation, skin care, and beauty in one convenient location. Guests can choose from massage, facials, manicures and pedicures, acupressure, waxing, laser hair removal, brow and lash services, body treatments, body sculpting, and cryo sculpting."]],
                    ['title' => 'Where Can You Find a Full Body Massage in Langford?', 'paragraphs' => ["A full body massage is one of the most popular ways to ease tension and quiet a busy mind. Our therapists tailor each session to your comfort, from gentle and calming to firmer pressure for tight shoulders and back."]],
                    ['title' => 'Can You Book a Couples Spa Package in Langford?', 'paragraphs' => ["Yes. Couples packages let two people relax side by side, whether you are celebrating an anniversary, a birthday, or a quiet weekend together. Pair a massage with a facial, or add manicures and pedicures for a full day of pampering."]],
                    ['title' => 'Where Is Our Spa and When Are We Open?', 'paragraphs' => ["We are located at 101-745 Goldstream Ave in Langford, BC. Our hours are Monday to Friday, 9 AM to 7:30 PM, and Saturday and Sunday, 9:30 AM to 7:30 PM. Call (250) 478-2252 for appointments outside these hours or on statutory holidays."]],
                ],
                [
                    ['question' => 'What services does a day spa in Langford, BC offer?', 'answer' => 'A day spa offers treatments for relaxation, skin care, and beauty. At Spa A’lita, guests can book massage, facials, manicures, pedicures, acupressure, waxing, laser hair removal, brow and lash services, and body treatments in one visit.'],
                    ['question' => 'How do I book a spa appointment in Langford?', 'answer' => 'You can book online through the Book Now button on our website, or call (250) 478-2252.'],
                    ['question' => 'Do you offer couples massage or couples spa packages?', 'answer' => 'Yes. Couples packages let two guests enjoy treatments side by side, such as massage, facials, or manicures and pedicures.'],
                    ['question' => 'Can I buy a spa gift card?', 'answer' => 'Yes. Spa gift cards are available on our website for birthdays, holidays, and special occasions.'],
                ],
                'DaySpa'
            ),
            'monthly-specials' => self::page('/monthly-specials/', 'Spa Specials in Langford, BC | Monthly Spa Deals', 'Save with monthly spa specials in Langford, BC on massage, facials, and nail services. See this month’s offers and book your visit today.', 'Spa Specials in Langford, BC', 'Spa specials in Langford, BC give guests a way to enjoy trusted massage, facials, nail services, and more with seasonal savings. Spa A’lita updates its offers each month, so you can check the latest deals before you book.', [
                ['title' => 'What Are Monthly Spa Specials?', 'paragraphs' => ['Monthly spa specials are limited-time offers on selected treatments and packages. They change throughout the year, often around holidays, seasons, and special occasions.']],
                ['title' => 'How Do You Find the Best Spa Deals in Langford?', 'paragraphs' => ['Check this page at the beginning of each month, review the featured treatments, and ask our team about current offers when you call.']],
                ['title' => 'How Do You Book a Special?', 'paragraphs' => ['Use the Book Now button or contact our team, choose your treatment, and mention the special when you reserve.']],
            ], [
                ['question' => 'Do spa specials change every month?', 'answer' => 'Yes. Our specials are updated regularly, so the offers you see this month may be different next month.'],
                ['question' => 'Can I combine a special with a gift card?', 'answer' => 'Gift cards can usually be used toward spa services, including featured treatments. Ask our team for details when you book.'],
                ['question' => 'Are spa specials available for couples?', 'answer' => 'Some specials and packages are designed for two guests. Look at our spa packages or call to ask whether this month’s offer can be shared.'],
            ], 'Service'),
            'massages' => self::page('/massages/', 'Massage in Langford, BC | Full Body Massage', 'Book a full body massage in Langford, BC, with experienced therapists for relaxation and relief. Reserve your visit online today.', 'Massage in Langford, BC', 'Massage in Langford, BC at Spa A’lita offers full body massage, relaxation massage, and acupressure foot massage with trusted, experienced therapists. A massage can ease muscle tension, calm the mind, and support better sleep.', [
                ['title' => 'What Is a Full Body Massage?', 'paragraphs' => ['A full body massage works through the major muscle groups, usually including the back, shoulders, arms, legs, and feet. Your therapist adjusts pressure and technique to your comfort.']],
                ['title' => 'What Are the Benefits of Massage?', 'paragraphs' => ['Regular massage can help muscles relax, reduce feelings of stress, and improve your sense of well-being. It also gives you quiet time away from screens and schedules.']],
                ['title' => 'Can You Book a Couples Massage in Langford?', 'paragraphs' => ['Yes. A couples massage lets two guests relax in the same space at the same time for anniversaries, birthdays, or weekends away.']],
                ['title' => 'How Should You Prepare for Your Massage?', 'paragraphs' => ['Arrive a few minutes early, drink water, and wear comfortable clothing. Share your preferences and health conditions before your session begins.']],
            ], [
                ['question' => 'What should I expect during a full body massage?', 'answer' => 'You will discuss your goals with your therapist and lie on a comfortable massage table, draped for privacy.'],
                ['question' => 'How do I choose the right massage pressure?', 'answer' => 'Tell your therapist whether you prefer light, medium, or firm pressure and mention any sore areas.'],
                ['question' => 'How often should I get a massage?', 'answer' => 'It depends on your goals. Some guests book monthly, while others visit more often for tension relief.'],
            ], 'Service'),
            'body-treatments' => self::page('/body-treatments/', 'Body Treatments in Langford, BC | Body Spa Services', 'Explore body treatments in Langford, BC, designed to smooth and refresh your skin. Relax in our calm space and book your appointment online today.', 'Body Treatments in Langford, BC', 'Body treatments in Langford, BC at Spa A’lita help refresh, smooth, and relax skin from head to toe. These body spa services are a calming addition to any massage or facial.', [
                ['title' => 'What Are Body Treatments?', 'paragraphs' => ['Body treatments care for the skin of the body with cleansing, exfoliating, moisturizing, or relaxing methods to leave skin soft, smooth, and refreshed.']],
                ['title' => 'How Can You Combine Body Treatments With Other Services?', 'paragraphs' => ['Pair a body treatment with massage for deep relaxation, a facial for head-to-toe care, or manicures and pedicures for polished hands and feet.']],
            ], [
                ['question' => 'What is included in a body treatment?', 'answer' => 'Body treatments usually focus on cleansing, exfoliating, or hydrating the skin and may include a relaxing massage element.'],
                ['question' => 'How often should I get a body treatment?', 'answer' => 'Many guests enjoy a body treatment once a month or before special occasions.'],
                ['question' => 'Is a body treatment good for sensitive skin?', 'answer' => 'Often, yes, with the right approach. Tell our team about sensitivities or allergies when you book.'],
            ], 'Service'),
            'body-sculpting' => self::page('/body-sculpting/', 'Body Sculpting in Langford, BC | Non-Invasive Body Contouring', 'Explore non-invasive body sculpting in Langford, BC, to refine specific areas. Learn how it works and who it suits, then book your consultation today.', 'Body Sculpting in Langford, BC', 'Body sculpting in Langford, BC at Spa A’lita offers non-invasive body contouring to help refine the look of problem areas without surgery. An experienced team explains how treatments work, who they suit, and what results to expect.', [
                ['title' => 'What Is Body Sculpting?', 'paragraphs' => ['Body sculpting is a group of non-surgical treatments designed to improve the look of specific areas, such as the abdomen, thighs, or arms. It is not a weight-loss program.']],
                ['title' => 'Who Is a Good Candidate for Body Contouring?', 'paragraphs' => ['Body sculpting often suits adults close to their goal weight who want to refine a particular area. A consultation is the best first step.']],
            ], [
                ['question' => 'How does body sculpting work?', 'answer' => 'Body sculpting uses non-invasive methods to target specific areas and improve their look over time.'],
                ['question' => 'Is body sculpting the same as weight loss?', 'answer' => 'No. Body sculpting is designed to refine specific areas, not to replace healthy habits or weight-loss programs.'],
                ['question' => 'How do I book a body sculpting consultation?', 'answer' => 'Book online through our website or contact our team to discuss your goals and suitable options.'],
            ], 'Service'),
            'cryo-sculpting' => self::page('/cryo-sculpting/', 'Cryo Sculpting in Langford, BC | Non-Invasive Fat Freezing', 'Cryo sculpting in Langford, BC, for targeted body contouring. Learn how fat freezing works and what to expect, then book a consultation.', 'Cryo Sculpting in Langford, BC', 'Cryo sculpting in Langford, BC at Spa A’lita is a non-invasive fat freezing treatment that uses controlled cooling to target stubborn areas. It is designed for body contouring, not weight loss.', [
                ['title' => 'What Is Cryo Sculpting?', 'paragraphs' => ['Cryo sculpting is a body contouring method that uses controlled cooling on a targeted area. The goal is to refine a specific area rather than reduce overall body weight.']],
                ['title' => 'How Does Fat Freezing Work?', 'paragraphs' => ['A cooling applicator is placed on the chosen area for a set time. The body processes the treated cells naturally over the following weeks.']],
            ], [
                ['question' => 'Is cryo sculpting the same as weight loss?', 'answer' => 'No. Cryo sculpting targets specific areas and is not meant to replace diet, exercise, or a weight-loss program.'],
                ['question' => 'Is cryo sculpting painful?', 'answer' => 'Many guests describe a cooling sensation at first, followed by numbness in the treated area.'],
                ['question' => 'How long until I see results?', 'answer' => 'Results develop gradually over several weeks and vary from person to person.'],
            ], 'Service'),
            'manicures-and-pedicures' => self::page('/manicures-and-pedicures/', 'Manicures and Pedicures in Langford, BC | Nail Care', 'Manicures and pedicures in Langford, BC, from a trusted nail team. Enjoy relaxing care for polished hands and feet. Book your appointment today.', 'Manicures and Pedicures in Langford, BC', 'Manicures and pedicures in Langford, BC at Spa A’lita offer relaxing care for neat, polished hands and feet. Our experienced nail team focuses on cleanliness, comfort, and attention to detail.', [
                ['title' => 'What Is a Manicure and Pedicure?', 'paragraphs' => ['A manicure and pedicure combines care for the hands with care for the feet, typically including nail shaping, cuticle care, and polish if you choose.']],
                ['title' => 'How Do You Care for Your Nails Between Visits?', 'paragraphs' => ['Moisturize daily, wear gloves for cleaning, avoid using your nails as tools, and keep cuticles hydrated with oil.']],
            ], [
                ['question' => 'What is the difference between a manicure and a pedicure?', 'answer' => 'A manicure cares for your hands and nails, while a pedicure cares for your feet and toenails.'],
                ['question' => 'How often should I get a manicure and pedicure?', 'answer' => 'Many guests visit every few weeks to keep their nails neat and polished.'],
            ], 'Service'),
            'waxing' => self::page('/waxing/', 'Waxing in Langford, BC | Face and Body Waxing', 'Professional waxing in Langford, BC, for smooth skin on the face and body. Our experienced estheticians focus on comfort and cleanliness. Book your waxing appointment today.', 'Waxing in Langford, BC', 'Waxing in Langford, BC at Spa A’lita offers hair removal for smooth skin, with experienced estheticians who focus on comfort and cleanliness.', [
                ['title' => 'What Is Waxing and How Does It Work?', 'paragraphs' => ['Waxing removes hair from the root using warm wax that is applied to the skin and removed quickly, keeping hair away longer than shaving.']],
                ['title' => 'How Should You Prepare for Your Waxing Appointment?', 'paragraphs' => ['Let hair grow to the length your esthetician recommends, exfoliate gently a day before, and avoid sun exposure or heavy lotions right before your visit.']],
            ], [
                ['question' => 'Does waxing hurt?', 'answer' => 'Waxing can feel like a quick pull, and comfort varies from person to person.'],
                ['question' => 'How long does waxing last?', 'answer' => 'Many guests enjoy smooth skin for several weeks, depending on the area and hair growth cycle.'],
                ['question' => 'Can I wax if I have sensitive skin?', 'answer' => 'Often, yes. Tell your esthetician about sensitivities, medications, or skin conditions before your service.'],
            ], 'Service'),
            'spa-packages' => self::page('/spa-packages/', 'Spa Packages in Langford, BC | Couples Spa Packages', 'Spa packages in Langford, BC, for you or two. Combine couples massage, facials, nail services, and more into one relaxing visit. Book your spa package today.', 'Spa Packages in Langford, BC', 'Spa packages in Langford, BC at Spa A’lita bring together massage, facials, nail services, and body treatments in one relaxing visit, for individuals or couples.', [
                ['title' => 'What Are Spa Packages?', 'paragraphs' => ['Spa packages combine two or more treatments into one planned experience that flows from one treatment to the next.']],
                ['title' => 'What Is Included in a Couples Spa Package?', 'paragraphs' => ['Couples packages let two guests enjoy treatments side by side. Popular combinations include massage, facials, or manicures and pedicures.']],
                ['title' => 'Can You Give a Spa Package as a Gift?', 'paragraphs' => ['Yes. A spa gift card lets the recipient choose the treatments and time that suit them.']],
            ], [
                ['question' => 'What is a spa package?', 'answer' => 'A spa package bundles several treatments into one relaxing visit.'],
                ['question' => 'Do you offer couples packages?', 'answer' => 'Yes. Couples packages let two guests enjoy massage, facials, or nail services side by side.'],
                ['question' => 'Can I customize my spa package?', 'answer' => 'Yes. Tell our team what you would like, and we will help you choose treatments and timing.'],
            ], 'Service'),
        ];
    }

    public static function find(string $slug): ?array
    {
        $pages = self::all();

        return $pages[$slug] ?? null;
    }

    private static function page(
        string $path,
        string $title,
        string $description,
        string $h1,
        string $aiOverview,
        array $sections,
        array $faqs,
        string $schemaType
    ): array {
        $slug = trim($path, '/') ?: 'home';
        $url = 'https://spaalita.ca'.($path === '/' ? '/' : $path);

        $graph = [
            [
                '@type' => 'WebSite',
                '@id' => 'https://spaalita.ca/#website',
                'url' => 'https://spaalita.ca/',
                'name' => "Spa A'lita",
                'inLanguage' => 'en-CA',
            ],
            [
                '@type' => 'WebPage',
                '@id' => $url.'#webpage',
                'url' => $url,
                'name' => $title,
                'description' => $description,
                'inLanguage' => 'en-CA',
                'isPartOf' => ['@id' => 'https://spaalita.ca/#website'],
                'about' => ['@id' => 'https://spaalita.ca/#organization'],
                'speakable' => ['@type' => 'SpeakableSpecification', 'cssSelector' => ['h1', '.ai-overview']],
            ],
        ];

        if ($slug === 'home') {
            array_unshift($graph, [
                '@type' => ['DaySpa', 'HealthAndBeautyBusiness', 'LocalBusiness'],
                '@id' => 'https://spaalita.ca/#organization',
                'name' => "Spa A'lita",
                'url' => 'https://spaalita.ca/',
                'telephone' => '+1-250-478-2252',
                'email' => 'spaalitaoffice@shaw.ca',
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => '101-745 Goldstream Ave',
                    'addressLocality' => 'Langford',
                    'addressRegion' => 'BC',
                    'postalCode' => 'V9B 2X4',
                    'addressCountry' => 'CA',
                ],
                'areaServed' => [['@type' => 'City', 'name' => 'Langford']],
            ]);
        }

        if ($slug !== 'home') {
            $graph[] = [
                '@type' => 'Service',
                '@id' => $url.'#service',
                'name' => $h1,
                'serviceType' => $schemaType,
                'description' => $aiOverview,
                'url' => $url,
                'provider' => ['@id' => 'https://spaalita.ca/#organization'],
                'areaServed' => [['@type' => 'City', 'name' => 'Langford']],
            ];
        }

        if ($faqs !== []) {
            $graph[] = [
                '@type' => 'FAQPage',
                'mainEntity' => array_map(
                    static fn (array $faq): array => [
                        '@type' => 'Question',
                        'name' => $faq['question'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
                    ],
                    $faqs
                ),
            ];
        }

        return [
            'slug' => $slug,
            'path' => $path,
            'url' => $url,
            'title' => $title,
            'description' => $description,
            'h1' => $h1,
            'aiOverview' => $aiOverview,
            'sections' => $sections,
            'faqs' => $faqs,
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@graph' => $graph,
            ],
        ];
    }
}
