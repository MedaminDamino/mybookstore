<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class LocaleSubscriber implements EventSubscriberInterface
{
    private const SUPPORTED_LOCALES = ['en', 'fr', 'ar'];
    private const DEFAULT_LOCALE = 'en';

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        
        // Try to see if the locale has been set as a routing parameter
        $locale = $request->attributes->get('_locale');
        
        if (!$locale) {
            // Try locale from query parameter
            $locale = $request->query->get('_locale');
        }
        
        if (!$locale) {
            // Try locale from session
            $locale = $request->getSession()->get('_locale');
        }
        
        // Validate locale
        if (!in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = self::DEFAULT_LOCALE;
        }
        
        // Set locale in request
        $request->setLocale($locale);
        
        // Store in session for persistence
        $request->getSession()->set('_locale', $locale);
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // Must be registered before default Locale listener (priority 20)
            KernelEvents::REQUEST => [['onKernelRequest', 25]],
        ];
    }
}
