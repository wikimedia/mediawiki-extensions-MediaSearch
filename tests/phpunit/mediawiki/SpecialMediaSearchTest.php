<?php

namespace MediaWiki\Extension\MediaSearch\Tests\MediaWiki;

use MediaWiki\Api\ApiMain;
use MediaWiki\Api\ApiResult;
use MediaWiki\Context\IContextSource;
use MediaWiki\Extension\MediaSearch\Special\SpecialMediaSearch;
use MediaWiki\Request\FauxRequest;
use MediaWiki\Tests\Specials\SpecialPageTestBase;

/**
 * @covers \MediaWiki\Extension\MediaSearch\Special\SpecialMediaSearch
 * @group Database
 */
class SpecialMediaSearchTest extends SpecialPageTestBase {

	/** @var ApiMain|null */
	private $api = null;

	protected function setUp(): void {
		parent::setUp();
		$this->setUserLang( 'qqx' );
	}

	/**
	 * @dataProvider provideExecute
	 */
	public function testExecute( $extraParams ) {
		$params = [ 'title' => 'Special:MediaSearch' ];

		foreach ( $extraParams as $param => $value ) {
			$params[$param] = $value;
		}

		$request = new FauxRequest( $params );
		$request->setRequestURL( '/test/index.php' );

		// If the special page executes without raising
		// an exception that is sufficient for this test
		$this->executeSpecialPage( '', $request );
		$this->addToAssertionCount( 1 );
	}

	public static function provideExecute() {
		return [
			'Simple invalid param value' => [
				[ 'search' => 'test', 'continue' => 'invalidvalue', ]
			],
		];
	}

	public function testSearchIdIsPassedFromInternalApiResponse() {
		$apiContext = null;
		$api = $this->createMock( ApiMain::class );
		$api->method( 'setContext' )->willReturnCallback(
			static function ( IContextSource $context ) use ( &$apiContext ) {
				$apiContext = $context;
			}
		);
		// Do the same as the CirrusSearch APIAfterExecute hook
		$api->method( 'execute' )->willReturnCallback(
			static function () use ( &$apiContext ) {
				$apiContext->getRequest()->response()->header( 'X-Search-ID: test-search-id' );
			}
		);
		$api->method( 'getResult' )->willReturn( new ApiResult( false ) );
		$this->api = $api;

		$request = new FauxRequest( [
			'title' => 'Special:MediaSearch',
			'search' => 'test',
			'type' => 'image',
		] );
		$request->setRequestURL( '/test/index.php' );

		[ , $response ] = $this->executeSpecialPage( '', $request );
		$this->assertSame( 'test-search-id', $response->getHeader( 'X-Search-ID' ) );
	}

	protected function newSpecialPage() {
		if ( $this->api ) {
			$services = $this->getServiceContainer();
			return new SpecialMediaSearch(
				$services->getSearchEngineFactory(),
				$services->getUserOptionsManager(),
				$services->getLinkRenderer(),
				'MediaSearch',
				$this->api
			);
		}
		return $this->getServiceContainer()->getSpecialPageFactory()->getPage( 'MediaSearch' );
	}

}
