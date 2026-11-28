<?php
/**
 * Copyright © Vendor. All rights reserved.
 */
declare(strict_types=1);

namespace Vendor\CustomTheme\Setup\Patch\Data;

use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\View\Design\Theme\ThemeProviderInterface;
use Magento\Theme\Model\Data\Design\Config as DesignConfig;
use Magento\Theme\Model\Theme\Registration as ThemeRegistration;

/**
 * Assigns the Vendor/customtheme storefront theme at the default scope.
 */
class AssignCustomTheme implements DataPatchInterface
{
    /**
     * Full path of the theme to assign (area/vendor/name).
     */
    private const THEME_FULL_PATH = 'frontend/Vendor/customtheme';

    /**
     * Configuration path that stores the assigned theme ID.
     */
    private const XML_PATH_THEME_ID = 'design/theme/theme_id';

    /**
     * @var ThemeRegistration
     */
    private ThemeRegistration $themeRegistration;

    /**
     * @var ThemeProviderInterface
     */
    private ThemeProviderInterface $themeProvider;

    /**
     * @var WriterInterface
     */
    private WriterInterface $configWriter;

    /**
     * @var ReinitableConfigInterface
     */
    private ReinitableConfigInterface $reinitableConfig;

    /**
     * @var IndexerRegistry
     */
    private IndexerRegistry $indexerRegistry;

    /**
     * @param ThemeRegistration $themeRegistration
     * @param ThemeProviderInterface $themeProvider
     * @param WriterInterface $configWriter
     * @param ReinitableConfigInterface $reinitableConfig
     * @param IndexerRegistry $indexerRegistry
     */
    public function __construct(
        ThemeRegistration $themeRegistration,
        ThemeProviderInterface $themeProvider,
        WriterInterface $configWriter,
        ReinitableConfigInterface $reinitableConfig,
        IndexerRegistry $indexerRegistry
    ) {
        $this->themeRegistration = $themeRegistration;
        $this->themeProvider = $themeProvider;
        $this->configWriter = $configWriter;
        $this->reinitableConfig = $reinitableConfig;
        $this->indexerRegistry = $indexerRegistry;
    }

    /**
     * Assign the custom theme and refresh the design configuration grid.
     *
     * @return $this
     * @throws LocalizedException
     */
    public function apply(): self
    {
        // setup:upgrade registers new themes in Magento_Theme's RecurringData, which runs
        // after all data patches, so register them here to be safe on fresh environments.
        $this->themeRegistration->register();

        $theme = $this->themeProvider->getThemeByFullPath(self::THEME_FULL_PATH);
        if (!$theme->getId()) {
            throw new LocalizedException(
                __(
                    'The theme "%1" is not registered. Check that app/design/%1 exists and has '
                    . 'valid registration.php and theme.xml files.',
                    self::THEME_FULL_PATH
                )
            );
        }

        $this->configWriter->save(
            self::XML_PATH_THEME_ID,
            $theme->getId(),
            ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
            0
        );

        // The grid indexer reads values through the config object, so drop its cached data first.
        $this->reinitableConfig->reinit();
        $this->indexerRegistry->get(DesignConfig::DESIGN_CONFIG_GRID_INDEXER_ID)->reindexAll();

        return $this;
    }

    /**
     * @inheritdoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
