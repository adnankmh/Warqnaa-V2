import 'dart:io';
import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter/material.dart';
import 'package:warqna_mobile/main.dart';
import 'package:warqna_mobile/services/api_client.dart';

class ResponseApi extends WarqnaApiClient {
  @override
  Future<Map<String,dynamic>> bootstrap() async {
    final file = File(Platform.environment['BLUE_FIXTURE']!);
    return jsonDecode(await file.readAsString()) as Map<String,dynamic>;
  }
}

void main() {
  final controller = AppController(api: ResponseApi())..authToken='local-test'..serverConnected=true;
  setUpAll(() async {
    expect(await controller.refreshPlayerCatalog(),isTrue);
    expect(controller.visibleGames.length,12);
  });
  testWidgets('Real offer price in Arabic and English', (tester) async {
    final body = await ResponseApi().bootstrap();
    controller.syncServerStoreR36(body['store']);
    final item = controller.storeProductsR36.single;
    expect(controller.priceFor(item),751);
    expect(blueSavings(controller,item),250);
    for (final lang in ['ar','en']) {
      controller.localeCode=lang;
      await tester.pumpWidget(MaterialApp(home:Scaffold(body:BlueOfferReceipt(controller:controller,product:item))));
      expect(find.text(lang=='ar'?'أسبوع الموج الأزرق':'Blue Wave Week'),findsOneWidget);
      expect(tester.takeException(),isNull);
    }
  });
  for (final lang in ['ar','en']) {
    testWidgets('Laravel editor to Flutter rules in $lang', (tester) async {
      controller.localeCode=lang;
      final title = lang == 'ar' ? 'هاند الأبطال' : 'Champions Hand';
      final note = lang == 'ar' ? 'رتّب أوراقك في مجموعات قبل النزول.' : 'Arrange your cards in groups before melding.';
      expect(controller.gameName('hand'), title);
      expect(controller.ruleNote('hand',lang),note);
      await tester.pumpWidget(MaterialApp(home: Builder(builder:(context)=> Scaffold(
        body:TextButton(onPressed:()=>showRules(context,lang,'hand',controller:controller),child: const Text('Open'))))));
      await tester.tap(find.text('Open'));
      await tester.pumpAndSettle();
      expect(find.textContaining(title),findsOneWidget);
      expect(find.text(note),findsOneWidget);
      expect(tester.takeException(),isNull);
    });
  }
}
