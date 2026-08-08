<?php
require_once __DIR__ . '/../includes/functions.php';

$page_id      = 'disclaimer';
$page_title   = 'Disclaimer';
$page_eyebrow = 'Legal';
$page_intro   = 'Information on AQZTools is provided in good faith for general guidance. This page outlines what we do and don\'t guarantee, especially for tools related to finance, religion, and personal decisions.';
$page_updated = '2026-04-15';
$page_canon   = '/disclaimer.php';

$sections = [
    [
        'id'    => 'general',
        'title' => 'General disclaimer',
        'body'  => '<p>Content and tools on ' . SITE_NAME . ' are provided for informational purposes only. While we put real care into accuracy, we make no representations or warranties regarding the completeness, accuracy, reliability, or availability of any tool or article on the site.</p>',
    ],
    [
        'id'    => 'not-financial-advice',
        'title' => 'Not financial advice',
        'body'  => '<p>Calculators related to Zakat, Fitrana, Qurbani, or any other financial obligation are <strong>educational aids</strong> — not financial advice. Always verify your numbers with a qualified financial advisor or scholar before acting on them. We are not responsible for decisions you make based on calculator outputs.</p>',
    ],
    [
        'id'    => 'not-religious-ruling',
        'title' => 'Not a religious ruling',
        'body'  => '<p>Islamic content, calculations, and guides are based on widely-accepted scholarly opinions but are not a substitute for guidance from a qualified scholar (\'aalim/mufti). Differences of opinion exist among schools of thought (madhabs) on certain matters. For binding religious rulings (fatwa), please consult a qualified scholar familiar with your specific situation.</p>',
    ],
    [
        'id'    => 'accuracy',
        'title' => 'Accuracy of information',
        'body'  => '<p>We try to keep all information on the site current and accurate, but rules, prices (gold/silver), prayer times, and calendars can change. If you spot something incorrect, please <a href="' . url('/contact.php') . '">let us know</a>.</p>',
    ],
    [
        'id'    => 'external-links',
        'title' => 'External links disclaimer',
        'body'  => '<p>Links to external websites are provided for convenience and do not signify endorsement. We have no control over the content or availability of those sites. Use external links at your own risk.</p>',
    ],
    [
        'id'    => 'use-at-own-risk',
        'title' => 'Use at your own risk',
        'body'  => '<p>You agree that you use this website and its tools entirely at your own risk. ' . ORG_NAME . ' shall not be liable for any losses or damages arising directly or indirectly from your use of the site.</p>',
    ],
    [
        'id'    => 'changes',
        'title' => 'Changes to this disclaimer',
        'body'  => '<p>We may update this disclaimer at any time. The "last updated" date at the top reflects the most recent revision. Please review periodically.</p>',
    ],
];

include __DIR__ . '/../includes/legal-page.php';
