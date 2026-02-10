<?php
namespace Dagou\Google\ViewHelpers;

use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Page\AssetCollector;
use TYPO3Fluid\Fluid\Core\Exception;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

class AnalyticsViewHelper extends AbstractViewHelper {
    /**
     * @param \TYPO3\CMS\Core\Page\AssetCollector $assetCollector
     * @param \TYPO3\CMS\Core\Configuration\ExtensionConfiguration $extensionConfiguration
     */
    public function __construct(
        private readonly AssetCollector $assetCollector,
        private readonly ExtensionConfiguration $extensionConfiguration,
    ) {}

    /**
     * @return void
     */
    public function initializeArguments(): void {
        $this->registerArgument('id', 'string', 'Tracking/Measurement ID');
        $this->registerArgument('nonce', 'string', 'Define a cryptographic nonce (number used once) used to whitelist inline styles in a style-src Content-Security-Policy.');
    }

    /**
     * @return void
     * @throws \TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException
     * @throws \TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException
     */
    public function render(): void {
        if (($id = $this->arguments['id'] ?? $this->extensionConfiguration->get('google', 'analyticsId')) === '') {
            return;
        }

        if (!preg_match('/^(?:UA-\d+-\d+|G-\w+)$/', $id)) {
            throw new Exception('Invalid tracking id(UA-XXXXXXXX-XX) or measurement id(G-XXXXXXXX).', 1669343682);
        }

        $nonce = $this->arguments['nonce'] ?? '';

        $this->assetCollector->addJavaScript(
            'google.analytics.'.$id,
            '//www.googletagmanager.com/gtag/js?id='.$id,
            $nonce ? [
                'async' => TRUE,
                'nonce' => $nonce,
            ] : [
                'async' => TRUE,
            ]
        );
        $this->assetCollector->addInlineJavaScript(
            'google.analytics.'.$this->arguments['id'].'.config',
            'window.dataLayer = window.dataLayer || [];'
                .'function gtag(){dataLayer.push(arguments);}'
                .'gtag(\'js\', new Date());'
                .'gtag(\'config\', \''.$this->arguments['id'].'\');',
            $nonce ? [
                'nonce' => $nonce,
            ] : []
        );
    }
}