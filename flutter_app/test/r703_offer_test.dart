import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:warqna_mobile/main.dart';
import 'package:warqna_mobile/services/api_client.dart';

void main() {
  for (final language in ['ar','en']) {
    testWidgets('Offer savings and expiry in $language', (tester) async {
      final app = AppController(api:WarqnaApiClient())..serverConnected=true..localeCode=language;
      final row = {'key':'reef703','category':'profile_cover','price':751,'original_price':1001,
        'offer_title':{'ar':'عرض الموج','en':'Wave deal'},'discount_percent':25,
        'offer_ends_at':DateTime.now().toUtc().add(const Duration(days:2)).toIso8601String()};
      app.syncServerStoreR36([row]);
      final product = app.storeProductsR36.single;
      expect(blueSavings(app,product),250);
      await tester.pumpWidget(MaterialApp(home:Scaffold(body:SizedBox(width:260,
        child:BlueOfferReceipt(controller:app,product:product)))));
      expect(find.text(language=='ar'?'عرض الموج':'Wave deal'),findsOneWidget);
      expect(find.text(language=='ar'?'توفّر 250 توكن':'Save 250 tokens'),findsOneWidget);
      expect(tester.takeException(),isNull);
      app.syncServerStoreR36([{...row,'offer_ends_at':'2001-01-01T00:00:00Z'}]);
      expect(blueSavings(app,product),0);
      expect(app.priceFor(product),1001);
      expect(await app.buy(product,confirmedPrice:751),isFalse);
    });
  }
}
