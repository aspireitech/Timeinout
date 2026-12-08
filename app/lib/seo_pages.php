<?php
// Search landing pages: clockinoutapp.com/<slug> for what people type into Google (Search Console queries).
// One page per search intent, 400-700 words of plain, useful text, real screenshots (assets/img/shots/, demo data only)
// and a Start free / Book a demo button. Rendered by app/views/platform/seo_page.php; listed in sitemap.xml and the footers.
// Every claim must match what the product really does today.

const SEO_PAGES = [
    'clock-in-and-out-app' => [
        'title' => 'Free Clock In and Out App for Any Tablet or Phone',
        'desc' => 'A free clock in and out app for small teams: staff tap their name or scan a QR badge on any tablet, hours add up by themselves, and reports arrive by email.',
        'nav' => 'Clock in and out app', 'industry' => 'office',
        'eyebrow' => 'Clock in and out app',
        'h1' => 'A clock in and out app that runs on any tablet',
        'lead' => 'Put a tablet or phone at the door. Staff tap their name, or scan a QR badge, to clock in and out. You see who is working right now, and the hours add up by themselves.',
        'sections' => [
            ['How clocking in works', [
                'Open your ClockInOut kiosk in the web browser of any iPad, Android tablet or phone and leave it by the door. There is nothing to install and no time clock hardware to buy. When someone arrives, they tap their name (or search for it) and press In. When they leave, they do the same and press Out. With a QR badge, printed on a card or kept on their phone, the kiosk camera signs them in or out in about a second.',
                'Every clock-in and clock-out is saved with the date and time, so you never have to read handwriting on a punch card again. If someone forgets to clock out, missed sign-out reminders (on by default) send them a short email the next morning, and your daily report lists who never signed out.',
            ]],
            ['Hours ready for payroll', [
                'ClockInOut adds up the hours for every person, every day and every week. Open Reports, choose daily, weekly, monthly or any date range, and download the hours as a PDF or a CSV file that opens in Excel or Google Sheets. You can also have the reports emailed to you, your manager or your bookkeeper at 7:00 every morning, every Monday or on the first of the month.',
            ]],
            ['Is there a free clock in and out app?', [
                'Yes. The ClockInOut Free plan is free for as long as you like for teams of up to 10 people, with one admin login. It includes the kiosk, live attendance, visitor sign-in and the daily email report. When you grow, paid plans start at $39 a month for up to 75 people, and every new account starts with a free trial without a credit card.',
            ]],
            ['More than a time clock', [
                'The same kiosk can also sign in visitors (name, company and who they are visiting) and, for schools and daycares, sign children in and out with the parent or guardian who brought or collected them. In an emergency, Roll call on your phone lists everyone in the building so you can tick them off outside.',
                'Each business gets its own private space with its own address, sign-in codes are emailed to admins instead of shared passwords, contact details are stored encrypted, and every change is written to an audit log.',
            ]],
            ['Set up in an afternoon', [
                'Sign up in a minute, then send us your staff list as an Excel or CSV file, or even a photo, and we set it up for you for free. Or import it yourself: match the columns once and everyone is in. Put the tablet by the door and you are done.',
            ]],
        ],
        'shots' => [
            ['kiosk-start.jpg', 'ClockInOut kiosk on a tablet with large buttons for staff, students and visitors to sign in or out', 'The kiosk: one tap to start'],
            ['hours-report.jpg', 'Weekly hours report showing each staff member\'s total hours, with PDF and CSV download buttons', 'Weekly hours, ready to download for payroll'],
            ['qr-badges.jpg', 'Printable QR badges for each person so they can clock in by scanning instead of searching their name', 'QR badges for one-second clock-in'],
        ],
    ],
    'digital-sign-in-sheet' => [
        'title' => 'Digital Sign-In Sheet App for Any Tablet',
        'desc' => 'Replace the paper sign-in sheet with a digital sign-in sheet on any tablet. Staff, visitors, students and parents sign in and out with a tap. Live list, reports by email.',
        'nav' => 'Digital sign-in sheet', 'industry' => 'office',
        'eyebrow' => 'Digital sign-in sheet',
        'h1' => 'A digital sign-in sheet that fills itself in',
        'lead' => 'The clipboard by the door is hard to read, easy to forget and impossible to search. ClockInOut turns any tablet into a digital sign-in sheet: people tap to sign in and out, and you always know who is here.',
        'sections' => [
            ['What is wrong with the paper sheet', [
                'A paper sign-in sheet looks simple, but it costs time every day. Names are unreadable, times are guessed, pages go missing, and at the end of the month someone has to type everything into a spreadsheet. Worst of all, in a fire drill nobody can say who is still in the building.',
            ]],
            ['How the digital sign-in sheet works', [
                'Open your ClockInOut kiosk in the browser of any tablet or phone and leave it where the clipboard used to be. Everyone on your lists (staff, students, members, residents) taps their name to sign in or out. Visitors who are not on a list tap Visitor and type their name, company and who they are visiting. Every entry is saved with the exact date and time.',
                'For schools, daycares and after-school programs, the sign-out screen shows the child\'s parents and guardians on file, so you have a dated record of who collected each child. An "Authorized relative" button lets someone else type their name, and you can turn it off.',
            ]],
            ['See who is here, from anywhere', [
                'The dashboard shows a live list of who is signed in right now on any phone or computer. Today\'s attendance shows who is present, who has gone home and who has not arrived. In an emergency, Roll call lists everyone in the building so you can tick them off as they are counted outside; anyone left unticked is missing.',
            ]],
            ['Reports you no longer type', [
                'Daily, weekly and monthly reports are built for you, with every sign-in and sign-out, total hours and counts. Download them as PDF or CSV, or have them emailed at 7:00 to as many people as you like. Need last March? Pick any date range.',
            ]],
            ['Works for any front door', [
                'Schools and daycares use it for drop-off and pickup, tutoring centers for student sessions, offices and clinics for staff and visitors, gyms for member check-in and construction sites for crews and subcontractors. Each list can have its own way to sign in: tap a name, search for it, or scan a QR badge. Material pickups, like worksheets or packages, are logged on the same screen.',
            ]],
            ['From paper to tablet in one afternoon', [
                'Send us a photo of your current sheet or your Excel list and we import everyone for you. Print QR badges if you want one-second sign-in, put the tablet on a stand by the door, and keep the paper sheet for one more day if it makes you feel better. Most places never go back.',
            ]],
            ['Free to start', [
                'The Free plan covers up to 10 people with one admin login, free for as long as you like. Larger teams start with a free trial, no credit card, and plans from $39 a month. Send us your list in any format and we set it up for you.',
            ]],
        ],
        'shots' => [
            ['kiosk-search.jpg', 'Digital sign-in sheet on a tablet: a person types the first letters of their name to find it', 'Find your name in two letters'],
            ['attendance-today.jpg', 'Today\'s attendance with everyone who is present, gone home or not arrived yet', 'Today\'s attendance at a glance'],
            ['roll-call.jpg', 'Emergency roll call listing everyone signed in, with tick boxes to count them outside', 'Emergency roll call in one tap'],
        ],
    ],
    'visitor-sign-in-app' => [
        'title' => 'Visitor Sign-In App for iPad and Android',
        'desc' => 'A simple visitor sign-in app for the front desk: visitors type their name, company and who they are visiting on any tablet. Live list, roll call and daily reports.',
        'nav' => 'Visitor sign-in app', 'industry' => 'office',
        'eyebrow' => 'Visitor sign-in app',
        'h1' => 'A visitor sign-in app for your front desk',
        'lead' => 'Visitors sign in on a tablet at reception with their name, company and who they are visiting. You get a live list of who is in the building and a dated visitor log, without a paper book.',
        'sections' => [
            ['How visitors sign in', [
                'Open your ClockInOut kiosk in the browser of any iPad, Android tablet or phone and place it at reception. A visitor taps Visitor, types their name and company, and can say who they are visiting. They tap again when they leave. Each visit is saved with the date and the time in and out, so your visitor log is complete and easy to search.',
                'Staff use the same kiosk to clock in and out, so one tablet covers the whole front door: employees, contractors, visitors and, in schools, parents picking up children.',
            ]],
            ['Know who is in the building', [
                'The dashboard shows everyone signed in right now, on your phone or computer. If you need to evacuate, open Roll call: it lists every staff member and visitor who is signed in, and you tick each person as they are counted outside. Anyone left unticked is missing. A paper visitor book cannot do that.',
            ]],
            ['A visitor log you can use', [
                'Every visit appears in the activity log and in your daily, weekly and monthly reports. Download them as PDF or CSV, or have them emailed at 7:00. When someone asks who came in last Tuesday afternoon, you have the answer in seconds.',
            ]],
            ['Private by design', [
                'Each business has its own private space and address. Admins sign in with a code sent to their email, contact details are stored encrypted, and every change is recorded in an audit log. We never sell or share your visitors\' details.',
            ]],
            ['Who uses a visitor sign-in app', [
                'Offices use it for clients, interview candidates and couriers. Clinics and dental offices use it for vendors and reps. Schools and daycares use it for volunteers, contractors and parents, and construction sites for subcontractors and inspectors. Wherever people come and go, one screen at the door tells you who is inside.',
            ]],
            ['Set up in minutes', [
                'Sign up, add your staff list (or send it to us and we do it for you) and open the kiosk on the reception tablet. Visitor sign-in works from the start. Add your logo and colors so the screen looks like your front desk, and choose who receives the daily report.',
            ]],
            ['Simple pricing', [
                'Start with the Free plan for up to 10 people and one admin login, free for as long as you like, or start a free trial of a paid plan without a credit card. Paid plans start at $39 a month. There is no hardware to buy: use the tablet you already have.',
            ]],
        ],
        'shots' => [
            ['kiosk-start.jpg', 'Visitor sign-in app on a tablet at reception with a Visitor button next to staff sign-in', 'Visitors tap Visitor and sign in as a guest'],
            ['dashboard-live.jpg', 'Live dashboard showing everyone signed in now, including visitors, and the latest sign-ins', 'Who is in the building right now'],
            ['phone-dashboard.jpg', 'The same live list of who is here, on a phone', 'On your phone, wherever you are'],
        ],
    ],
];
