<?php
require_once __DIR__ . '/../includes/functions.php';

$page_id      = 'terms';
$page_title   = 'Terms & Conditions';
$page_eyebrow = 'Legal';
$page_intro   = 'The terms below govern your use of AQZTools. By using the site, you agree to them. They are written in plain language so anyone can read them — not just lawyers.';
$page_updated = '2026-04-15';
$page_canon   = '/terms.php';

$sections = [
    [
        'id'    => 'overview',
        'title' => 'Overview',
        'body'  => '<p>Welcome to ' . SITE_NAME . '. We provide free, browser-based online tools and a blog at <a href="' . SITE_URL . '">' . SITE_URL . '</a>. By accessing or using the site, you agree to be bound by these terms. If you do not agree, please do not use the site.</p>',
    ],
    [
        'id'    => 'use-of-service',
        'title' => 'Use of the service',
        'body'  => '<p>You may use AQZTools for any lawful personal or commercial purpose. You agree not to:</p>
                    <ul>
                        <li>Use the site to violate any applicable law or regulation.</li>
                        <li>Attempt to disrupt or compromise the security or integrity of the site.</li>
                        <li>Scrape, mirror, or republish the site without prior written consent.</li>
                        <li>Use automated means to access the site at a rate that affects others.</li>
                    </ul>',
    ],
    [
        'id'    => 'no-account',
        'title' => 'No account required',
        'body'  => '<p>You do not need to register to use any tool. We do not collect personal information unless you voluntarily provide it (e.g. via the contact form or newsletter).</p>',
    ],
    [
        'id'    => 'intellectual-property',
        'title' => 'Intellectual property',
        'body'  => '<p>All content on this site — including text, graphics, code, logos, and the AQZTools name — is the property of ' . ORG_NAME . ' or used with permission. You may not copy, reproduce, or distribute it without consent, except for personal, non-commercial reference.</p>
                    <p>Tool outputs that you generate (e.g. calculator results, generated text) belong to you. You are free to use them however you wish.</p>',
    ],
    [
        'id'    => 'third-party-links',
        'title' => 'Third-party links',
        'body'  => '<p>Some pages may include links to third-party websites. We do not control or endorse those sites and are not responsible for their content, policies, or practices. Use them at your own discretion.</p>',
    ],
    [
        'id'    => 'limitation-of-liability',
        'title' => 'Limitation of liability',
        'body'  => '<p>The site and its tools are provided "as is" without warranty of any kind. While we strive for accuracy, we make no guarantee that any tool, calculation, or article is error-free. You are responsible for verifying outputs before relying on them — especially for financial, religious, or legal matters.</p>
                    <p>To the maximum extent permitted by law, ' . ORG_NAME . ' will not be liable for any indirect, incidental, or consequential damages arising from your use of the site.</p>',
    ],
    [
        'id'    => 'changes',
        'title' => 'Changes to these terms',
        'body'  => '<p>We may revise these terms from time to time. The "last updated" date at the top reflects the most recent change. Continued use of the site after a change constitutes acceptance of the updated terms.</p>',
    ],
    [
        'id'    => 'contact',
        'title' => 'Contact',
        'body'  => '<p>Questions about these terms? Reach us at <a href="mailto:' . SITE_EMAIL . '">' . SITE_EMAIL . '</a> or through the <a href="' . url('/contact.php') . '">contact page</a>.</p>',
    ],
];

include __DIR__ . '/../includes/legal-page.php';
