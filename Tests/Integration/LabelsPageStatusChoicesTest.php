<?php

declare(strict_types=1);

/*
 * This file is part of the Thelia package.
 * http://www.thelia.net
 *
 * (c) OpenStudio <info@thelia.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace ChronopostLabel\Tests\Integration;

use ChronopostLabel\ChronopostLabel;
use ChronopostLabel\Config\ChronopostLabelConst;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Thelia\Model\OrderStatusQuery;
use Thelia\Test\FixtureFactory;
use Thelia\Test\WebIntegrationTestCase;

/**
 * The labels page offers what to do with the order status once a label is generated.
 */
final class LabelsPageStatusChoicesTest extends WebIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $admin = (new FixtureFactory($this->getPropelConnection()))->admin();
        $admin->eraseCredentials();

        $this->getService('event_dispatcher')->addListener(
            KernelEvents::REQUEST,
            static function (RequestEvent $event) use ($admin): void {
                $session = $event->getRequest()->getSession();
                $session->start();
                $session->set('thelia.admin_user', $admin);
            },
            200,
        );

        // The page hides its form when the label directory cannot be used.
        ChronopostLabel::setConfigValue(ChronopostLabelConst::CHRONOPOST_LABEL_LABEL_DIR, sys_get_temp_dir());
    }

    #[Test]
    public function bothStatusListsOfferTheirChoices(): void
    {
        $page = $this->client->request('GET', '/admin/module/ChronopostLabel/labels');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        self::assertSame(
            ['default', 'other', 'none'],
            $page->filter('#choice_status option')->extract(['value']),
        );
        self::assertCount(OrderStatusQuery::create()->count(), $page->filter('#status_select option'));
    }
}
