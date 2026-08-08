<?php
require_once __DIR__ . '/../includes/functions.php';

$page_id      = 'privacy';
$page_title   = 'Privacy Policy';
$page_eyebrow = 'Legal';
$page_intro   = 'Your privacy matters. This document explains what information AQZTools collects, how we use it, and the choices you have. Written in plain English — no legal jargon.';
$page_updated = '2026-04-15';
$page_canon   = '/privacy.php';

$sections = [
    [
        'id'    => 'tldr',
        'title' => 'TL;DR',
        'body'  => '<ul>
                        <li>We don\'t require accounts. There\'s nothing to sign up for.</li>
                        <li>Tools run in your browser. Your inputs don\'t leave your device unless you submit a form.</li>
                        <li>We use privacy-respecting analytics (page counts, no individual tracking).</li>
                        <li>Your email — if you give it — is used only for the newsletter or to reply to you.</li>
                        <li>We don\'t sell, rent, or share your data with third parties.</li>
                    </ul>',
    ],
    [
        'id'    => 'information-we-collect',
        'title' => 'Information we collect',
        'body'  => '<p>We collect the minimum needed to run the site:</p>
                    <ul>
                        <li><strong>Tool inputs</strong> — values you enter into a calculator are processed in your browser. We do not transmit or store them.</li>
                        <li><strong>Email address</strong> — only if you submit the contact form or newsletter signup.</li>
                        <li><strong>Anonymous usage stats</strong> — page views, referrer, country (no IP stored), browser type. This helps us understand which tools matter and which articles to write next.</li>
                        <li><strong>Cookies</strong> — see the cookies section below.</li>
                    </ul>',
    ],
    [
        'id'    => 'how-we-use',
        'title' => 'How we use your information',
        'body'  => '<ul>
                        <li>To respond to your message (contact form).</li>
                        <li>To send newsletter updates you have opted into.</li>
                        <li>To improve the site — fix bugs, add tools you actually use.</li>
                        <li>To meet any legal obligations.</li>
                    </ul>
                    <p>We never use your data for personalised advertising or behavioural profiling.</p>',
    ],
    [
        'id'    => 'cookies',
        'title' => 'Cookies',
        'body'  => '<p>We use a minimal number of cookies:</p>
                    <ul>
                        <li><strong>Essential cookies</strong> — required for the site to function (e.g. remembering your dark/light theme preference).</li>
                        <li><strong>Analytics cookies</strong> — anonymous, aggregated visit data via a privacy-respecting analytics provider.</li>
                    </ul>
                    <p>You can disable cookies in your browser settings, but parts of the site may not work as expected.</p>',
    ],
    [
        'id'    => 'third-parties',
        'title' => 'Third-party services',
        'body'  => '<p>We use a small number of third-party services to operate the site:</p>
                    <ul>
                        <li><strong>Web hosting</strong> — to serve the site.</li>
                        <li><strong>Email delivery</strong> — for newsletter and contact replies.</li>
                        <li><strong>Analytics</strong> — for anonymous usage stats.</li>
                    </ul>
                    <p>Each is bound by their own privacy policy. We choose providers that align with our privacy-first approach.</p>',
    ],
    [
        'id'    => 'your-rights',
        'title' => 'Your rights',
        'body'  => '<p>You have the right to:</p>
                    <ul>
                        <li>Request a copy of any personal data we hold on you.</li>
                        <li>Request correction or deletion of your data.</li>
                        <li>Withdraw consent for the newsletter at any time (unsubscribe link in every email).</li>
                        <li>Lodge a complaint with your local data protection authority.</li>
                    </ul>
                    <p>Email <a href="mailto:' . SITE_EMAIL . '">' . SITE_EMAIL . '</a> for any of the above. We respond within 30 days.</p>',
    ],
    [
        'id'    => 'data-retention',
        'title' => 'Data retention',
        'body'  => '<p>Contact form messages are kept for 12 months unless an ongoing conversation requires longer. Newsletter emails are kept until you unsubscribe. Anonymous analytics are retained for 26 months.</p>',
    ],
    [
        'id'    => 'children',
        'title' => 'Children\'s privacy',
        'body'  => '<p>AQZTools is intended for general audiences. We do not knowingly collect data from children under 13. If you believe a child has submitted personal data, contact us and we will delete it.</p>',
    ],
    [
        'id'    => 'changes',
        'title' => 'Changes to this policy',
        'body'  => '<p>If we materially change this policy, we will update the "last updated" date and, where appropriate, notify newsletter subscribers. Continued use of the site after a change constitutes acceptance.</p>',
    ],
    [
        'id'    => 'contact',
        'title' => 'Contact',
        'body'  => '<p>Privacy questions? Email <a href="mailto:' . SITE_EMAIL . '">' . SITE_EMAIL . '</a> or use the <a href="' . url('/contact.php') . '">contact page</a>.</p>',
    ],
];

include __DIR__ . '/../includes/legal-page.php';
