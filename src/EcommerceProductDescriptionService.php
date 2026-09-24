<?php

declare(strict_types=1);

namespace SharpAPI\EcommerceProductDescription;

use GuzzleHttp\Exception\GuzzleException;
use InvalidArgumentException;
use SharpAPI\Core\Client\SharpApiClient;

/**
 * @api
 */
class EcommerceProductDescriptionService extends SharpApiClient
{
    /**
     * Initializes a new instance of the class.
     *
     * @throws InvalidArgumentException if the API key is empty.
     */
    public function __construct()
    {
        parent::__construct(config('sharpapi-ecommerce-product-description.api_key'));
        $this->setApiBaseUrl(
            config(
                'sharpapi-ecommerce-product-description.base_url',
                'https://sharpapi.com/api/v1'
            )
        );
        $this->setApiJobStatusPollingInterval(
            (int) config(
                'sharpapi-ecommerce-product-description.api_job_status_polling_interval',
                5)
        );
        $this->setApiJobStatusPollingWait(
            (int) config(
                'sharpapi-ecommerce-product-description.api_job_status_polling_wait',
                180)
        );
        $this->setUseCustomInterval(
            (bool) config(
                'sharpapi-ecommerce-product-description.api_job_status_use_polling_interval',
                false)
        );
        $this->setUserAgent('SharpAPILaravelEcommerceProductDescription/1.0.0');
    }

    /**
     * Generates a detailed product description based on provided product data.
     * Provide as many details and parameters of the product to get the best marketing description possible.
     * Comes in handy with populating product catalog data and bulk products processing.
     *
     * @throws GuzzleException
     *
     * @api
     */
    public function generateProductDescription(
        string $productData,
        ?string $language = 'English',
        ?int $maxQuantity = null,
        ?int $maxLength = null,
        ?string $voiceTone = null,
        ?string $context = null
    ): string {
        $response = $this->makeRequest(
            'POST',
            '/ecommerce/product_description',
            [
                'content' => $productData,
                'language' => $language,
                'max_quantity' => $maxQuantity,
                'max_length' => $maxLength,
                'voice_tone' => $voiceTone,
                'context' => $context,
            ]);

        return $this->parseStatusUrl($response);
    }
}
