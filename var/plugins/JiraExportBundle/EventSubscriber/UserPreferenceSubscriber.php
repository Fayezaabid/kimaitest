<?php

/*
 * This file is part of the JiraExportBundle for Kimai.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\JiraExportBundle\EventSubscriber;

use App\Entity\UserPreference;
use App\Event\UserPreferenceEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;

final class UserPreferenceSubscriber implements EventSubscriberInterface
{
    public const KIMAI_TOKEN = 'jira_plugin_kimai_token';
    public const JIRA_TOKEN = 'jira_plugin_jira_token';

    public static function getSubscribedEvents(): array
    {
        return [
            UserPreferenceEvent::class => ['onUserPreference', 100],
        ];
    }

    public function onUserPreference(UserPreferenceEvent $event): void
    {
        // Kimai Token preference
        $kimaiToken = new UserPreference(self::KIMAI_TOKEN, '');
        $kimaiToken
            ->setType(PasswordType::class)
            ->setSection('jira_integration')
            ->setOrder(9000)
            ->setOptions([
                'label' => 'Kimai Token',
                'required' => false,
                'always_empty' => false,
                'attr' => [
                    'autocomplete' => 'off',
                    'placeholder' => 'Enter your Kimai API token',
                ],
            ]);

        // Jira Token preference
        $jiraToken = new UserPreference(self::JIRA_TOKEN, '');
        $jiraToken
            ->setType(PasswordType::class)
            ->setSection('jira_integration')
            ->setOrder(9001)
            ->setOptions([
                'label' => 'Jira Token',
                'required' => false,
                'always_empty' => false,
                'attr' => [
                    'autocomplete' => 'off',
                    'placeholder' => 'Enter your Jira API token',
                ],
            ]);

        $event->addPreference($kimaiToken);
        $event->addPreference($jiraToken);
    }
}
