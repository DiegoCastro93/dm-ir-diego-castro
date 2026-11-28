<?php
/**
 * Copyright © Vendor. All rights reserved.
 */
declare(strict_types=1);

namespace Vendor\ProductDescription\Block\Product\View;

use Magento\Catalog\Block\Product\View\Description as CatalogDescription;

/**
 * Appends a custom note to the product description rendered in the "Details" tab.
 */
class Description extends CatalogDescription
{
    /**
     * Layout name of the full description block on the product page.
     */
    private const DESCRIPTION_BLOCK_NAME = 'product.info.description';

    /**
     * Render the original block output and append the note to the full description only.
     *
     * The same class also renders other product attributes (e.g. product.info.overview
     * for the short description), so those blocks are returned untouched.
     *
     * @return string
     */
    public function toHtml()
    {
        $html = parent::toHtml();

        if ($this->getNameInLayout() !== self::DESCRIPTION_BLOCK_NAME || trim($html) === '') {
            return $html;
        }

        return $html . '<p class="vendor-product-description-note">'
            . $this->_escaper->escapeHtml(__('Descripción modificada por Vendor_Module'))
            . '</p>';
    }
}
