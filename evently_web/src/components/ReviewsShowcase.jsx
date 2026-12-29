import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import api from '../api/axios';
import './ReviewsShowcase.css';

export default function ReviewsShowcase() {
  const [reviews, setReviews] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    api.get('/api/reviews/showcase')
      .then((res) => setReviews(res.data || []))
      .catch(() => setReviews([]))
      .finally(() => setLoading(false));
  }, []);

  if (!loading && reviews.length === 0) return null;

  return (
    <section className="reviews-showcase">
      <div className="reviews-showcase__inner">
        <header className="reviews-showcase__head">
          <p className="reviews-showcase__kicker">What clients say</p>
          <h2 className="reviews-showcase__heading">Trusted by real clients.</h2>
        </header>

        {loading ? (
          <div className="reviews-showcase__loading">Loading reviews…</div>
        ) : (
          <div className="reviews-showcase__grid">
            {reviews.map((r) => (
              <motion.div
                key={r.id}
                initial={{ opacity: 0, y: 20 }}
                whileInView={{ opacity: 1, y: 0 }}
                viewport={{ once: true, amount: 0.2 }}
                transition={{ duration: 0.5 }}
              >
                <Link
                  to={`/providers/${r.provider.id}`}
                  className="reviews-showcase__card"
                >
                  <div className="reviews-showcase__stars">
                    {'★'.repeat(r.rating)}{'☆'.repeat(5 - r.rating)}
                  </div>
                  <p className="reviews-showcase__comment">
                    "{r.comment}"
                  </p>
                  <div className="reviews-showcase__meta">
                    <strong>{r.client}</strong>
                    <span>
                      {r.provider.business_name}
                      {r.provider.category ? ` · ${r.provider.category}` : ''}
                    </span>
                  </div>
                </Link>
              </motion.div>
            ))}
          </div>
        )}
      </div>
    </section>
  );
}